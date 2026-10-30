<?php

namespace App\Http\Controllers\api\v1;

use App\Enums\PermissionEnum;
use App\Helper;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\LicenseResource;
use App\Http\Resources\v1\UserResource;
use App\Models\Company;
use App\Models\PosDevice;
use App\Models\Staff;
use App\Models\StaffSession;
use App\Models\Shift;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;
use Seshac\Otp\Otp;

class AuthController extends Controller
{
    public function validateLicenceKey(Request $request)
    {
        $request->merge([
            'license_key' => Helper::normalizeLicenseKey($request->input('license_key')),
        ]);

        // Validate email and password
        $validator = Validator::make($request->all(), [
            'license_key' => 'required|string|exists:companies,license_key',
        ]);

        // Return errors if validation failed
        if ($validator->fails()) {
            return $this->return_api(false, Response::HTTP_UNPROCESSABLE_ENTITY, null, null, $validator->errors());
        }

        // Get license
        $license = $validator->validated()['license_key'];
        // Search for the license
        $company = Company::where('license_key', $license)->first();
        // $company->domain = $company->user->tenant->domains()->pluck('domain')->first();
        // $company->tenant_token = $company->user->tenant->id;

        // If license key valid
        if ($company != null) {
            // Return response with user resource model
            return $this->return_api(true, Response::HTTP_OK, null, new LicenseResource($company), null);
        }

        return $this->return_api(false, Response::HTTP_UNAUTHORIZED, trans('auth.failed'), null, null);
    }

    // Verify user email
    public function verifyEmail(Request $request)
    {

        $user = User::where('email', $request->email)->first();

        if (! $user->hasVerifiedEmail()) {
            $verify = Otp::validate($user->id, $request->otp);
            if ($verify->status) {
                // Valid
                $user->markEmailAsVerified();

                return $this->return_api(true, Response::HTTP_OK, null, null, null);
            } else {
                // Invalid
                return $this->return_api(false, Response::HTTP_UNPROCESSABLE_ENTITY, null, null, null);
            }
        }

        return $this->return_api(false, Response::HTTP_OK, 'Email already verified', null, null);
    }

    // Resend email verification
    public function resendEmailVerification(Request $request)
    {
        $user = User::where('username', $request->username)->first();
        if ($user->hasVerifiedEmail()) {
            return $this->return_api(false, Response::HTTP_BAD_REQUEST, 'Email already verified', null, null);
        }

        try {
            $this->buildEmailVerificationMessage($user);

            return $this->return_api(true, Response::HTTP_OK, 'Email verification link sent', null, null);
        } catch (Exception $e) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $e->getMessage(), null, null);
        }
    }

    // Send Email Verification Code
    protected function buildEmailVerificationMessage($user)
    {
        // Generate Code for current user
        $otp = Otp::generate($user->id);

        if ($otp->status) {
            $data = ['title' => trans('auth.verify_title'), 'email' => $user->email, 'otp' => $otp];
            // SendEmailVerificationCode::dispatch($data);
        } else {
            return $this->return_api(false, Response::HTTP_UNPROCESSABLE_ENTITY, $otp->message, null, null);
        }
    }

    // Login
    public function login(Request $request)
    {
        $request->merge([
            'license_key' => Helper::normalizeLicenseKey($request->input('license_key')),
        ]);

        // Validate email and password
        $validator = Validator::make($request->all(), [
            'email' => 'required|string',
            'password' => 'required|string',
            'license_key' => 'required|string|exists:companies,license_key',
        ]);

        // Return errors if validation failed
        if ($validator->fails()) {
            return $this->return_api(false, Response::HTTP_UNPROCESSABLE_ENTITY, null, null, $validator->errors());
        }

        // Find the company and check access control
        $company = Company::where('license_key', $validator->validated()['license_key'])->first();

        // Check if company is banned
        if ($company->accessControl && $company->accessControl->is_banned) {
            return $this->return_api(false, Response::HTTP_FORBIDDEN, trans('auth.company_banned'), null, null);
        }

        // Check if access control is active and expired
        if ($company->accessControl && $company->accessControl->is_active && $company->accessControl->end_date?->isPast()) {
            return $this->return_api(false, Response::HTTP_FORBIDDEN, trans('auth.access_expired'), null, null);
        }

        // If login successfull
        if (Auth::attempt([
            'email' => $validator->validated()['email'],
            'password' => $validator->validated()['password'],
        ], true)) {
            // Get user using auth
            $user = Auth::user();

            // Check if user belongs to the expected company
            if ($user->staff->company->license_key !== $request->license_key) {
                Auth::logout(); // Log out the user

                return $this->return_api(false, Response::HTTP_UNAUTHORIZED, trans('auth.failed'), null, null);
            }

            // If user email already verified
            // if ($user->hasVerifiedEmail()) {
            // Create access token
            $user->access_token = $user->createToken('auth-token')->plainTextToken;

            // Return response with user resource model
            return $this->return_api(true, Response::HTTP_OK, null, new UserResource($user), null);
            // } else {
            //     $userTemp = new User();
            //     $userTemp->email = $user->email;

            //     // Revoke current user token
            //     Auth::user()->currentAccessToken()->delete();
            //     // Email not verified
            //     return $this->return_api(false, Response::HTTP_FORBIDDEN, trans("auth.email_not_verified"), $userTemp, null);
            // }
        }

        return $this->return_api(false, Response::HTTP_UNAUTHORIZED, trans('auth.failed'), null, null);
    }

    public function logout()
    {
        // Revoke current user token
        $user = Auth::user()->currentAccessToken()->delete();

        // deactivate pos device and close the shift if any
        $posDeviceId = request()->header('pos-device-id');
        if ($posDeviceId) {
            $posDevice = PosDevice::find($posDeviceId);
            if ($posDevice) {
                $posDevice->is_active = false;
                $posDevice->save();
            }
        }

        return $this->return_api(true, Response::HTTP_OK, null, null, null);
    }

    /**
     * Release only the staff PIN session bound to this bearer token and POS device.
     *
     * This intentionally does not touch the device, its owner token, or any shift.
     */
    public function logoutStaffSession(Request $request)
    {
        $posDeviceId = $request->header('pos-device-id');
        if (! $posDeviceId || ! PosDevice::find($posDeviceId)) {
            return $this->return_api(false, Response::HTTP_UNPROCESSABLE_ENTITY, __('Invalid POS Device ID'), null, null);
        }

        /** @var PersonalAccessToken $accessToken */
        $accessToken = $request->attributes->get('staff_session_access_token');

        $result = DB::transaction(function () use ($accessToken, $posDeviceId) {
            $staffSession = StaffSession::query()
                ->where('personal_access_token_id', $accessToken->getKey())
                ->lockForUpdate()
                ->first();

            if (! $staffSession) {
                return 'not_a_staff_session';
            }

            if ($staffSession->pos_device_id !== $posDeviceId) {
                return 'wrong_device';
            }

            if ($staffSession->released_at) {
                return 'already_released';
            }

            $staffSession->forceFill(['released_at' => now()])->save();
            $accessToken->forceFill(['expires_at' => now()])->save();

            $staff = Staff::query()
                ->whereKey($staffSession->staff_id)
                ->lockForUpdate()
                ->first();

            if ($staff?->current_shift_id && Shift::query()
                ->whereKey($staff->current_shift_id)
                ->where('pos_device_id', $posDeviceId)
                ->exists()) {
                $staff->update(['current_shift_id' => null]);
            }

            return 'released';
        });

        if ($result === 'wrong_device') {
            return $this->return_api(false, Response::HTTP_FORBIDDEN, __('This staff session belongs to another POS device.'), null, null);
        }

        return $this->return_api(
            true,
            Response::HTTP_OK,
            $result === 'released' ? __('Staff session released.') : __('Staff session already released.'),
            null,
            null,
        );
    }

    // Login
    public function loginPin(Request $request)
    {
        // Check pos device id from the header
        $posDeviceId = $request->header('pos-device-id');
        $posDevice = PosDevice::find($posDeviceId);

        if (! $posDeviceId || ! $posDevice) {
            return $this->return_api(false, Response::HTTP_UNPROCESSABLE_ENTITY, __('Invalid POS Device ID'), null, null);
        }

        $companyId = $posDevice->outlet->company_id;
        // Validation remains the same
        $validator = Validator::make($request->all(), [
            'pin' => 'required|exists:staff,pin,company_id,' . $companyId,
        ]);

        if ($validator->fails()) {
            return $this->return_api(false, Response::HTTP_UNPROCESSABLE_ENTITY, __('Invalid PIN'), null, $validator->errors());
        }

        // Find the staff member and associated user
        $staff = Staff::where('pin', $validator->validated()['pin'])
            ->where('company_id', $companyId)
            ->whereHas('user')
            ->first();

        if (! $staff->user->can(PermissionEnum::AccessPOS()->value)) {
            return $this->return_api(false, Response::HTTP_UNAUTHORIZED, __('You do not have permission to access POS device'), null, null);
        }

        $token = DB::transaction(function () use ($staff, $posDeviceId) {
            // Locking the staff row makes two simultaneous device logins resolve
            // deterministically instead of creating two active staff sessions.
            $lockedStaff = Staff::query()->whereKey($staff->getKey())->lockForUpdate()->firstOrFail();

            $activeSessionOnAnotherDevice = StaffSession::query()
                ->active()
                ->where('staff_id', $lockedStaff->getKey())
                ->where('pos_device_id', '!=', $posDeviceId)
                ->whereHas('posDevice', fn ($query) => $query->where('is_active', true))
                ->exists();

            if ($activeSessionOnAnotherDevice) {
                return null;
            }

            // Sessions created before this release feature have no device-bound
            // token record. Keep their existing shift-based protection until a
            // subsequent PIN login creates a StaffSession for that device.
            $legacyCurrentShift = $lockedStaff->currentShift()
                ->whereNull('closed_at')
                ->whereHas('posDevice', function ($query) use ($posDeviceId) {
                    $query->where('is_active', true)->where('id', '!=', $posDeviceId);
                })
                ->first();

            if ($legacyCurrentShift && ! StaffSession::query()
                ->where('staff_id', $lockedStaff->getKey())
                ->where('pos_device_id', $legacyCurrentShift->pos_device_id)
                ->exists()) {
                return null;
            }

            $existingSession = StaffSession::query()
                ->where('staff_id', $lockedStaff->getKey())
                ->where('pos_device_id', $posDeviceId)
                ->lockForUpdate()
                ->first();

            // Re-authenticating on the same device replaces the prior PIN token.
            if ($existingSession?->personal_access_token_id) {
                PersonalAccessToken::query()
                    ->whereKey($existingSession->personal_access_token_id)
                    ->update(['expires_at' => now()]);
            }

            /** @var NewAccessToken $newAccessToken */
            $newAccessToken = $lockedStaff->user->createToken('staff-pin-session');

            StaffSession::updateOrCreate(
                ['staff_id' => $lockedStaff->getKey(), 'pos_device_id' => $posDeviceId],
                [
                    'personal_access_token_id' => $newAccessToken->accessToken->getKey(),
                    'released_at' => null,
                ],
            );

            return $newAccessToken;
        });

        if (! $token) {
            return $this->return_api(false, Response::HTTP_UNAUTHORIZED, __('This staff already logged in on another device or outlet.'), null, null);
        }

        $user = $staff->user;
        $user->access_token = $token->plainTextToken;

        if ($user->access_token == null) {
            return $this->return_api(false, Response::HTTP_UNAUTHORIZED, __('Access token could not be generated'), null, null);
        }

        // Return response with user resource model
        return $this->return_api(true, Response::HTTP_OK, null, new UserResource($user), null);
    }
}
