<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Suspended</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }

        .email-container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #c0392b 0%, #96281b 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 300;
        }

        .header p {
            margin: 10px 0 0 0;
            font-size: 16px;
            opacity: 0.9;
        }

        .header-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .content {
            padding: 40px 30px;
        }

        .greeting {
            font-size: 18px;
            margin-bottom: 20px;
            color: #2c3e50;
        }

        .message {
            font-size: 16px;
            line-height: 1.8;
            margin-bottom: 25px;
            color: #555;
        }

        .alert-box {
            background-color: #fdf2f2;
            border-left: 4px solid #c0392b;
            padding: 20px;
            margin: 25px 0;
            border-radius: 5px;
        }

        .alert-box h3 {
            margin: 0 0 15px 0;
            color: #c0392b;
            font-size: 18px;
        }

        .alert-box p {
            margin: 0;
            color: #721c24;
        }

        .info-box {
            background-color: #f8f9fa;
            border-left: 4px solid #6c757d;
            padding: 20px;
            margin: 25px 0;
            border-radius: 5px;
        }

        .info-box h3 {
            margin: 0 0 15px 0;
            color: #2c3e50;
            font-size: 18px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding: 8px 0;
            border-bottom: 1px dashed #e0e0e0;
        }

        .info-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .info-label {
            color: #666;
            font-weight: 500;
        }

        .info-value {
            color: #2c3e50;
            font-weight: 600;
        }

        .reason-box {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px 20px;
            border-radius: 5px;
            margin: 25px 0;
        }

        .reason-box h4 {
            margin: 0 0 10px 0;
            color: #856404;
        }

        .reason-box p {
            margin: 0;
            color: #856404;
            font-size: 14px;
        }

        .contact-box {
            background-color: #e7f3ff;
            border: 1px solid #b6d4fe;
            padding: 15px 20px;
            border-radius: 5px;
            margin: 25px 0;
        }

        .contact-box h4 {
            margin: 0 0 10px 0;
            color: #084298;
        }

        .contact-box p {
            margin: 0;
            color: #084298;
            font-size: 14px;
        }

        .footer {
            background-color: #f8f9fa;
            padding: 25px 30px;
            text-align: center;
            font-size: 14px;
            color: #666;
            border-top: 1px solid #e0e0e0;
        }

        .footer p {
            margin: 5px 0;
        }
    </style>
</head>

<body>
    <div class="email-container">
        <div class="header">
            <div class="header-icon">⚠️</div>
            <h1>Account Suspended</h1>
            <p>Your access has been restricted</p>
        </div>

        <div class="content">
            <p class="greeting">Dear <?php echo e($company->name); ?> Team,</p>

            <div class="alert-box">
                <h3>⛔ Account Suspension Notice</h3>
                <p>
                    We regret to inform you that your account has been suspended. 
                    Access to your company's services has been temporarily restricted.
                </p>
            </div>

            <p class="message">
                This suspension means that you and your team members will no longer be able to 
                access the system until the issue is resolved. All active sessions have been 
                terminated and new logins will be blocked.
            </p>

            <div class="info-box">
                <h3>Account Details</h3>
                <div class="info-item">
                    <span class="info-label">Company</span>
                    <span class="info-value"><?php echo e($company->name); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Suspension Date</span>
                    <span class="info-value"><?php echo e(now()->format('F d, Y')); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Status</span>
                    <span class="info-value" style="color: #c0392b;">Suspended</span>
                </div>
            </div>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($reason): ?>
            <div class="reason-box">
                <h4>📋 Reason for Suspension</h4>
                <p><?php echo e($reason); ?></p>
            </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

            <div class="contact-box">
                <h4>📞 Need Help?</h4>
                <p>
                    If you believe this suspension was made in error or would like to resolve 
                    the issue, please contact our support team immediately. We're here to help 
                    you get your account back in good standing.
                </p>
            </div>

            <p class="message">
                We understand this may be inconvenient and we apologize for any disruption 
                to your business operations. Our team is committed to resolving this matter 
                as quickly as possible once the necessary steps have been taken.
            </p>
        </div>

        <div class="footer">
            <p>This is an automated notification from <?php echo e(config('app.name')); ?>.</p>
            <p>Please do not reply directly to this email.</p>
            <p>&copy; <?php echo e(date('Y')); ?> <?php echo e(config('app.name')); ?>. All rights reserved.</p>
        </div>
    </div>
</body>

</html>
<?php /**PATH D:\Git Projects\mts-pos-system-v2\resources\views/emails/account-banned.blade.php ENDPATH**/ ?>