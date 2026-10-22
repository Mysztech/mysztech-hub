# POS Outlet and Device Capacity Limits

## Status

Implemented design reference. Do not add a separate POS/outlet administration
module unless this scope changes.

## Goal

Allow a master admin to set, per company:

- the maximum number of outlets; and
- the maximum number of POS devices across all of that company's outlets.

The limits control future creation. They are not a deletion or deactivation
mechanism.

## Scope and ownership

Use the existing Admin-panel **Companies** resource as the configuration
surface. Add a `POS & Outlet Limits` section to the company form and usage
columns to the company list.

Do **not** create a second Company/POS Setup resource. The existing company
resource already owns company registration, access control, navigation,
authorisation, and company scoping. A duplicate resource would create two
places to configure the same company.

Actual outlet and POS-device creation remains in the Customer panel:

- outlets: `app/Filament/Customer/Resources/Outlets`;
- POS devices: `app/Filament/Customer/Resources/PosDevices`.

This feature only gives master admins control over capacity and visibility of
usage. It does not add an Admin-panel workflow for creating customer outlets
or devices.

## Data model

Add the following nullable integer columns to `companies`:

| Column | Meaning |
| --- | --- |
| `outlet_limit` | Maximum active outlet records for the company. |
| `pos_device_limit` | Maximum POS-device records belonging to all company outlets. |

`NULL` means **unlimited**. This is important for backwards compatibility:
existing companies must retain their current ability to operate after the
migration. `0` explicitly means that no new records of that type may be
created.

Update `App\Models\Company` to expose the fields as fillable, cast them as
integers, and add a `posDevices()` has-many-through relationship through
outlets if it is useful for aggregate counts in the Admin table.

## Access control and tenancy

Only the existing master-admin/super-admin capability may edit these limits.
Use the current Admin-panel authentication and Company policy conventions;
do not invent another permission set for this feature.

The existing `AdminCompanyScope` limits ordinary admins to their registered
companies unless they have `global_access`. Ensure master-admin accounts have
the existing `global_access` entitlement. Do not bypass this scope with
`withoutGlobalScopes()` merely to show capacity configuration.

Every capacity calculation must use the company owning the outlet/device,
never a client-supplied company ID. A POS device belongs to a company through
its `outlet_id`.

## Enforcement rules

Create one small domain service, for example
`App\Services\CompanyCapacityService`, which provides methods to:

1. Calculate outlet usage and remaining capacity for a company.
2. Calculate company-wide POS-device usage and remaining capacity.
3. Assert that an outlet may be created.
4. Assert that a POS device may be created for a supplied outlet.

The service must produce a user-safe validation error such as:

> POS device limit reached: this company already uses 3 of 3 devices.

Invoke it from the existing model creation boundaries:

- `OutletObserver::creating()` after the company has been resolved;
- `PosDeviceObserver::creating()` after resolving the device's outlet and its
  company.

This is the authoritative check. Customer-panel buttons may show the remaining
slots and disable creation when no slots remain, but UI checks alone are not
sufficient because creation paths can change over time.

## Behavioural decisions

| Situation | Required behaviour |
| --- | --- |
| A company is below its limit | Creation succeeds. |
| Usage equals the limit | New creation is rejected. |
| Limit is `NULL` | Creation is allowed without a cap. |
| Limit is `0` | No new records of that type may be created. |
| Limit is lowered below current usage | Keep current records; flag/display over-limit status; reject later creates. |
| Outlet or device is deleted | Capacity becomes available again. |
| A device moves between the company's outlets | Total device usage is unchanged. |
| Deleted outlet is restored | Restore must preflight the outlet and all restored devices; reject when either cap would be exceeded. |

Restoration currently occurs through `OutletRestoreService`; update its
preflight so it cannot bypass capacity controls. The master admin can increase
a limit before restoring historical data.

## UI requirements

### Admin panel

In the existing Company resource:

- Add numeric inputs for `Outlet limit` and `POS device limit`.
- Explain that an empty value means unlimited.
- Validate non-negative whole numbers.
- Display `used / limit` values in the company list; render unlimited as
  `used / Unlimited`.
- Clearly mark a company whose usage is above a newly lowered limit.

### Customer panel

On the existing Outlet and POS-device create actions:

- show remaining slots when a finite limit exists;
- disable or hide the create action when no slots remain; and
- still display the service validation error if the capacity changes while the
  form is open.

## Non-goals

- No separate Admin POS/outlet resource.
- No automatic deletion, deactivation, or reassignment when limits change.
- No per-outlet device limit; device capacity is company-wide.
- No new API endpoints. Current outlet and POS-device API controllers are
  read-only sync endpoints. Any future write endpoint must use the same capacity
  service.

## Implementation touchpoints

- New migration in `database/migrations/` for the two company columns.
- `app/Models/Company.php`.
- `app/Filament/Admin/Resources/Companies/CompanyResource.php`.
- `app/Filament/Customer/Resources/Outlets/Pages/ListOutlets.php` and
  `CreateOutlet.php`.
- `app/Filament/Customer/Resources/PosDevices/Pages/ListPosDevices.php`.
- `app/Observers/OutletObserver.php` and `PosDeviceObserver.php`.
- `app/Services/OutletRestoreService.php`.
- New focused Pest feature tests for capacity rules and access behaviour.

## Acceptance criteria

1. A master admin can configure either limit for a company in the existing
   Companies area.
2. Existing companies are unlimited until a limit is saved.
3. A customer cannot create an outlet or device beyond its company's limit.
4. POS-device counts include devices across every outlet in the company.
5. The backend rejects limit violations even if the Customer UI is bypassed.
6. Lowering a limit never removes existing business data.
7. Outlet restoration cannot cause a company to exceed either limit.
8. Non-master admins cannot modify another company's limits outside their
   existing scoped access.

## Verification

Run the focused Pest tests, then the full relevant suite and formatter:

```powershell
php artisan test --filter=CompanyCapacity
php artisan test
vendor/bin/pint --dirty
```

Before committing implementation changes, run the repository-required graph
analysis:

```powershell
node .gitnexus/run.cjs detect-changes --scope all --repo .
```
