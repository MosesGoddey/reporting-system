<?php
/**
 * Standard Footer - To be included in all frontend pages
 */
?>
<!-- Footer -->
<footer class="w-full border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 mt-auto">
    <div class="max-w-[1200px] mx-auto px-4 md:px-8 py-8 md:py-12">
        <!-- Main Footer Grid -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
            <!-- Column 1: Logo & About -->
            <div class="col-span-1 md:col-span-2">
                <div class="flex items-center gap-2 mb-4">
                    <span class="material-symbols-outlined text-2xl text-primary">gavel</span>
                    <span class="text-xl font-bold text-blue-900">WhistleTrack Nigeria</span>
                </div>
                <p class="text-slate-500 dark:text-slate-400 text-sm mb-4 leading-relaxed">
                    Empowering citizens to report corruption anonymously and securely. 
                    Together, we can build a transparent and accountable Nigeria.
                </p>
                <div class="flex gap-4">
                    <a href="#" class="text-slate-400 hover:text-primary transition-colors">
                        <span class="material-symbols-outlined">facebook</span>
                    </a>
                    <a href="#" class="text-slate-400 hover:text-primary transition-colors">
                        <span class="material-symbols-outlined">share</span>
                    </a>
                    <a href="#" class="text-slate-400 hover:text-primary transition-colors">
                        <span class="material-symbols-outlined">mail</span>
                    </a>
                    <a href="#" class="text-slate-400 hover:text-primary transition-colors">
                        <span class="material-symbols-outlined">alternate_email</span>
                    </a>
                </div>
            </div>
            
            <!-- Column 2: Quick Links -->
            <div>
                <h3 class="font-semibold text-gray-800 dark:text-white mb-4">Quick Links</h3>
                <ul class="space-y-2">
                    <li><a href="index.php" class="text-slate-500 hover:text-primary text-sm transition-colors">Report Corruption</a></li>
                    <li><a href="track.php" class="text-slate-500 hover:text-primary text-sm transition-colors">Track Report</a></li>
                    <li><a href="public_dashboard.php" class="text-slate-500 hover:text-primary text-sm transition-colors">Public Dashboard</a></li>
                    <li><a href="about.php" class="text-slate-500 hover:text-primary text-sm transition-colors">About Us</a></li>
                </ul>
            </div>
            
            <!-- Column 3: Resources -->
            <div>
                <h3 class="font-semibold text-gray-800 dark:text-white mb-4">Resources</h3>
                <ul class="space-y-2">
                    <li><a href="faq.php" class="text-slate-500 hover:text-primary text-sm transition-colors">FAQ</a></li>
                    <li><a href="#" class="text-slate-500 hover:text-primary text-sm transition-colors">Privacy Policy</a></li>
                    <li><a href="#" class="text-slate-500 hover:text-primary text-sm transition-colors">Terms of Service</a></li>
                    <li><a href="#" class="text-slate-500 hover:text-primary text-sm transition-colors">Whistleblower Act</a></li>
                </ul>
            </div>
        </div>
        
        <!-- Bottom Bar -->
        <div class="flex flex-col md:flex-row justify-between items-center pt-6 border-t border-slate-200 dark:border-slate-800">
            <p class="text-xs text-slate-500 dark:text-slate-400 text-center md:text-left">
                © <?php echo date('Y'); ?> WhistleTrack Nigeria. All rights reserved.
            </p>
            <div class="flex gap-6 mt-4 md:mt-0">
                <a href="#" class="text-xs text-slate-500 hover:text-primary transition-colors">Privacy Policy</a>
                <a href="#" class="text-xs text-slate-500 hover:text-primary transition-colors">Security Commitment</a>
                <a href="#" class="text-xs text-slate-500 hover:text-primary transition-colors">Whistleblower Pledge</a>
                <a href="#" class="text-xs text-slate-500 hover:text-primary transition-colors">Contact Support</a>
            </div>
        </div>
        
        <!-- Security Badge -->
        <div class="flex justify-center mt-6">
            <div class="inline-flex items-center gap-2 px-3 py-1 bg-gray-100 dark:bg-slate-800 rounded-full">
                <span class="material-symbols-outlined text-xs text-green-600">verified</span>
                <span class="text-[10px] text-slate-500">AES-256 Encrypted</span>
                <span class="w-1 h-1 bg-slate-300 rounded-full"></span>
                <span class="text-[10px] text-slate-500">SSL Secured</span>
                <span class="w-1 h-1 bg-slate-300 rounded-full"></span>
                <span class="text-[10px] text-slate-500">Anonymous Reporting</span>
            </div>
        </div>
    </div>
</footer>