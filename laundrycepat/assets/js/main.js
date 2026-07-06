// assets/js/main.js

// 1. Dark Mode Toggle Controller
function initTheme() {
    if (localStorage.getItem('theme') === 'dark' || 
        (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
}

function toggleTheme() {
    if (document.documentElement.classList.contains('dark')) {
        document.documentElement.classList.remove('dark');
        localStorage.setItem('theme', 'light');
    } else {
        document.documentElement.classList.add('dark');
        localStorage.setItem('theme', 'dark');
    }
}

// Initialize theme on load
document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    
    // Add event listeners to any theme toggle buttons
    const toggles = document.querySelectorAll('.theme-toggle');
    toggles.forEach(toggle => {
        toggle.addEventListener('click', toggleTheme);
    });
});

// 2. Toast Notifications Controller
function showToast(message, type = 'success') {
    // Remove existing toast container if not present
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'fixed top-5 right-5 z-[9999] flex flex-col gap-3 max-w-sm w-full pointer-events-none';
        document.body.appendChild(container);
    }
    
    const toast = document.createElement('div');
    toast.className = `p-4 rounded-xl shadow-lg border text-sm font-medium flex items-center gap-3 transition-all duration-300 transform translate-y-2 opacity-0 pointer-events-auto cursor-pointer`;
    
    // Set colors based on notification type
    if (type === 'success') {
        toast.className += ' bg-white text-slate-800 border-slate-100 dark:bg-slate-800 dark:text-slate-100 dark:border-slate-700';
        toast.innerHTML = `<span class="flex-shrink-0 w-6 h-6 flex items-center justify-center rounded-full bg-emerald-50 text-emerald-500 dark:bg-emerald-900/30"><i class="fa-solid fa-circle-check"></i></span> <span class="flex-grow">${message}</span>`;
    } else if (type === 'error') {
        toast.className += ' bg-white text-slate-800 border-slate-100 dark:bg-slate-800 dark:text-slate-100 dark:border-slate-700';
        toast.innerHTML = `<span class="flex-shrink-0 w-6 h-6 flex items-center justify-center rounded-full bg-rose-50 text-rose-500 dark:bg-rose-900/30"><i class="fa-solid fa-circle-xmark"></i></span> <span class="flex-grow">${message}</span>`;
    } else {
        toast.className += ' bg-white text-slate-800 border-slate-100 dark:bg-slate-800 dark:text-slate-100 dark:border-slate-700';
        toast.innerHTML = `<span class="flex-shrink-0 w-6 h-6 flex items-center justify-center rounded-full bg-blue-50 text-blue-500 dark:bg-blue-900/30"><i class="fa-solid fa-circle-info"></i></span> <span class="flex-grow">${message}</span>`;
    }
    
    container.appendChild(toast);
    
    // Trigger transition
    setTimeout(() => {
        toast.classList.remove('translate-y-2', 'opacity-0');
    }, 10);
    
    // Click to dismiss
    toast.addEventListener('click', () => {
        dismissToast(toast);
    });
    
    // Auto dismiss after 4 seconds
    setTimeout(() => {
        dismissToast(toast);
    }, 4000);
}

function dismissToast(toast) {
    toast.classList.add('opacity-0', 'translate-y-[-10px]');
    setTimeout(() => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    }, 300);
}
