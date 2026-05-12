<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Control Expiry Notice</title>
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
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header.warning {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        }

        .header.urgent {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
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

        .info-box {
            background-color: #f8f9fa;
            border-left: 4px solid #e74c3c;
            padding: 20px;
            margin: 25px 0;
            border-radius: 5px;
        }

        .info-box.warning {
            border-left-color: #f39c12;
        }

        .info-box.urgent {
            border-left-color: #e74c3c;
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

        .days-remaining {
            text-align: center;
            padding: 20px;
            margin: 20px 0;
        }

        .days-number {
            font-size: 48px;
            font-weight: bold;
            color: #e74c3c;
        }

        .days-text {
            font-size: 18px;
            color: #666;
            margin-top: 5px;
        }

        .action-required {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px 20px;
            border-radius: 5px;
            margin: 25px 0;
        }

        .action-required h4 {
            margin: 0 0 10px 0;
            color: #856404;
        }

        .action-required p {
            margin: 0;
            color: #856404;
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
        <div class="header <?php echo e($daysRemaining <= 3 ? 'urgent' : 'warning'); ?>">
            <h1>Access Control Expiry Notice</h1>
            <p>Important notification regarding your subscription</p>
        </div>

        <div class="content">
            <p class="greeting">Dear <?php echo e($company->name); ?> Team,</p>

            <p class="message">
                This is an important reminder that your access control subscription is 
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($daysRemaining === 1): ?>
                    <strong>expiring tomorrow</strong>.
                <?php else: ?>
                    expiring in <strong><?php echo e($daysRemaining); ?> days</strong>.
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                Please take action to ensure uninterrupted service.
            </p>

            <div class="days-remaining">
                <div class="days-number"><?php echo e($daysRemaining); ?></div>
                <div class="days-text"><?php echo e($daysRemaining === 1 ? 'Day' : 'Days'); ?> Remaining</div>
            </div>

            <div class="info-box <?php echo e($daysRemaining <= 3 ? 'urgent' : 'warning'); ?>">
                <h3>Subscription Details</h3>
                <div class="info-item">
                    <span class="info-label">Company</span>
                    <span class="info-value"><?php echo e($company->name); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Start Date</span>
                    <span class="info-value"><?php echo e($accessControl->start_date->format('F d, Y')); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Expiry Date</span>
                    <span class="info-value"><?php echo e($accessControl->end_date->format('F d, Y')); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Duration</span>
                    <span class="info-value"><?php echo e($accessControl->duration); ?> days</span>
                </div>
            </div>

            <div class="action-required">
                <h4>⚠️ Action Required</h4>
                <p>
                    To avoid any disruption to your services, please contact our support team 
                    or renew your subscription before the expiry date. Failure to renew may 
                    result in restricted access to the system.
                </p>
            </div>

            <p class="message">
                If you have already renewed your subscription, please disregard this message.
                For any questions or assistance, please don't hesitate to contact our support team.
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
<?php /**PATH D:\Git Projects\mts-pos-system-v2\resources\views/emails/access-control-expiry.blade.php ENDPATH**/ ?>