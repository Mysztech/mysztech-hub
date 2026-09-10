<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>License Key Barcode</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            padding: 40px;
            background: #ffffff;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            text-align: center;
        }

        .logo {
            margin-bottom: 30px;
        }

        .logo img {
            max-width: 250px;
            height: auto;
        }

        .header {
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 3px solid #3b82f6;
        }

        .header h1 {
            color: #1e40af;
            font-size: 32px;
            margin-bottom: 10px;
            font-weight: bold;
        }

        .header p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
        }

        .description {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 40px;
            border-left: 4px solid #3b82f6;
        }

        .description p {
            color: #475569;
            font-size: 14px;
            line-height: 1.8;
            text-align: left;
        }

        .barcode-section {
            background: #ffffff;
            padding: 30px;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
            margin-bottom: 30px;
        }

        .barcode-label {
            color: #1e293b;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .barcode-image {
            margin: 20px auto;
            padding: 20px;
            background: #ffffff;
            display: inline-block;
        }

        .barcode-image img {
            display: block;
            max-width: 100%;
            height: auto;
        }

        .license-key-value {
            margin-top: 20px;
            padding: 15px 20px;
            background: #f1f5f9;
            border-radius: 6px;
            display: inline-block;
        }

        .license-key-value .label {
            color: #64748b;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .license-key-value .value {
            color: #0f172a;
            font-size: 24px;
            font-weight: bold;
            font-family: 'Courier New', monospace;
            letter-spacing: 2px;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #e2e8f0;
            color: #94a3b8;
            font-size: 12px;
        }

        .footer p {
            margin-bottom: 5px;
        }

        .instructions {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 15px;
            margin-top: 30px;
            border-radius: 4px;
        }

        .instructions p {
            color: #78350f;
            font-size: 12px;
            text-align: left;
            line-height: 1.6;
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Logo -->
        <div class="logo">
            <img src="<?php echo e(public_path('images/logo_horizontal.png')); ?>" alt="Company Logo">
        </div>

        <!-- Header -->
        <div class="header">
            <h1>License Key Barcode</h1>
            <p>Official Company License Documentation</p>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($companyName)): ?>
                <p style="margin-top: 10px; font-size: 16px; color: #1e40af; font-weight: bold;"><?php echo e($companyName); ?></p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>

        <!-- Description -->
        <div class="description">
            <p>
                <strong>About This License:</strong><br>
                This document contains your official company license key in barcode format.
                The license key is unique to your organization and is required for system activation
                and authentication. Please keep this document in a secure location and present it
                when setting up your company profile or troubleshooting system access issues.
            </p>
        </div>

        <!-- Barcode Section -->
        <div class="barcode-section">
            <div class="barcode-label">Scan or Enter License Key</div>

            <div class="barcode-image">
                <img src="data:image/png;base64,<?php echo e($barcodeBase64); ?>" alt="License Key Barcode">
            </div>

            <div class="license-key-value">
                <div class="label">License Key</div>
                <div class="value"><?php echo e($licenseKey); ?></div>
            </div>
        </div>

        <!-- Instructions -->
        <div class="instructions">
            <p>
                <strong>Important:</strong> This license key is confidential and should not be shared with
                unauthorized personnel.
                If you believe your license key has been compromised, please contact your system administrator
                immediately.
            </p>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p><strong>Document Generated:</strong> <?php echo e($date); ?></p>
            <p>This is an official system-generated document.</p>
            <p>&copy; <?php echo e(date('Y')); ?> <?php echo e(config('app.name')); ?>. All rights reserved.</p>
        </div>
    </div>
</body>

</html>
<?php /**PATH D:\Projects\MHub\mts-pos-system-v2\resources\views/pdf/license-barcode.blade.php ENDPATH**/ ?>