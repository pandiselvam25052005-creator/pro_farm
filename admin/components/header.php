<?php
// admin/components/header.php
// Reusable admin header component
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - SmartFarm Admin' : 'SmartFarm Admin Panel'; ?></title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        body {
            background: #f1f5f9;
            color: #334155;
            min-height: 100vh;
            overflow-x: hidden;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* Ensure main content doesn't overflow */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 25px;
            background: #f8fafc;
            min-height: 100vh;
            width: calc(100% - 260px);
            transition: all 0.3s ease;
        }

        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            flex-wrap: wrap;
            gap: 15px;
        }

        .header-title h1 {
            font-size: 24px;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-title h1 i {
            color: #2e7d32;
        }

        .header-title p {
            color: #64748b;
            font-size: 14px;
            margin-top: 5px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 15px;
            background: #f8fafc;
            border-radius: 8px;
        }

        .user-profile i {
            font-size: 24px;
            color: #2e7d32;
        }

        .user-profile span {
            font-weight: 500;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
            .top-header {
                flex-direction: column;
                text-align: center;
            }
            .header-title h1 {
                justify-content: center;
            }
        }

        /* Fix for any overflow issues */
        img, canvas, table {
            max-width: 100%;
        }
    </style>
</head>
<body>
    <div class="admin-container">