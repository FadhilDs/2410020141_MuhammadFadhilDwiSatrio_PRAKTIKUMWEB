<?php
// components/header.php
require_once __DIR__ . '/../config/database.php';
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - LaundryCepat' : 'LaundryCepat - Smart Laundry Management System'; ?></title>
    
    <!-- Google Fonts Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- Custom Style CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Handle relative paths if at root vs subfolders -->
    <script>
        // Check local storage for dark theme to prevent flicker
        if (localStorage.getItem('theme') === 'dark' || 
            (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-slate-900 dark:text-slate-100 min-h-screen flex flex-col transition-colors duration-300">
<?php
// Display generic connection error if database is offline
if (isset($pdo_error)) {
    echo '<div class="bg-rose-600 text-white text-center py-2 text-xs font-semibold fixed top-0 left-0 w-full z-[99999] flex items-center justify-center gap-2">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>' . $pdo_error . ' Silakan akses <a href="../setup.php" class="underline hover:text-slate-200">Halaman Setup Database</a> untuk inisialisasi.</span>
          </div>';
}
?>
