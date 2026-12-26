<?php
/**
 * Shared Footer Template (includes/footer.php)
 * Included at the bottom of every page.
 * Renders the dark burgundy footer matching the reference layout and loads shared JS.
 */
?>
    </main>

    <!-- =========================================================
         DARK BURGUNDY FOOTER
         ========================================================= -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-top">
                <!-- Brand Monogram & Wordmark -->
                <div class="footer-brand">
                    <a href="<?php echo BASE_URL; ?>/index.php" class="footer-logo" aria-label="PARFUMANTO Home">
                        <svg class="brand-monogram" viewBox="0 0 44 34" width="38" height="30" fill="none" aria-hidden="true">
                            <path d="M12 29V6h7c4 0 6.5 2 6.5 5.5S23 17 19 17h-7" stroke="currentColor" stroke-width="1.35"/>
                            <path d="M21 29V6h7c4 0 6.5 2 6.5 5.5S32 17 28 17h-7" stroke="currentColor" stroke-width="1.35"/>
                            <line x1="9" y1="29" x2="15" y2="29" stroke="currentColor" stroke-width="1.1"/>
                            <line x1="18" y1="29" x2="24" y2="29" stroke="currentColor" stroke-width="1.1"/>
                        </svg>
                        <span class="footer-wordmark">PARFUMANTO</span>
                    </a>
                    <p class="footer-contact-line">AU NCSA BSESS-F26 CS181 &middot; concierge@parfumanto.com &middot; +92 312 345 6789</p>
                </div>

                <!-- Center Footer Links -->
                <nav class="footer-links" aria-label="Footer navigation">
                    <a href="<?php echo BASE_URL; ?>/shop.php">SHOP</a>
                    <span class="footer-sep" aria-hidden="true">|</span>
                    <a href="<?php echo BASE_URL; ?>/shop.php#brands">BRANDS</a>
                    <span class="footer-sep" aria-hidden="true">|</span>
                    <a href="<?php echo BASE_URL; ?>/about.php">ABOUT</a>
                    <span class="footer-sep" aria-hidden="true">|</span>
                    <a href="<?php echo BASE_URL; ?>/journal.php">JOURNAL</a>
                    <span class="footer-sep" aria-hidden="true">|</span>
                    <a href="<?php echo BASE_URL; ?>/contact.php">CONTACT</a>
                </nav>

                <!-- Right Social Icons (Instagram, Pinterest, Telegram) -->
                <div class="footer-socials" aria-label="Social Media">
                    <a href="https://instagram.com" target="_blank" rel="noopener" aria-label="Instagram (opens in a new tab)">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true" focusable="false">
                            <rect x="3" y="3" width="18" height="18" rx="5"></rect>
                            <circle cx="12" cy="12" r="4"></circle>
                            <circle cx="17.5" cy="6.5" r="0.8" fill="currentColor"></circle>
                        </svg>
                    </a>
                    <a href="https://pinterest.com" target="_blank" rel="noopener" aria-label="Pinterest (opens in a new tab)">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true" focusable="false">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M9.5 19l1.8-6.5c-.4-.7-.5-1.6-.2-2.4.5-1.3 1.8-2.1 3.1-1.9 1.6.2 2.4 1.6 2 3.3-.4 1.6-1.5 2.7-2.8 2.7-.7 0-1.3-.4-1.5-1"></path>
                        </svg>
                    </a>
                    <a href="https://t.me" target="_blank" rel="noopener" aria-label="Telegram (opens in a new tab)">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true" focusable="false">
                            <path d="M21 4L3 11.2l6.3 2.3L18 7.5l-6.5 7.4v4.6l3.2-3.1 4.1 2.9L21 4z"></path>
                        </svg>
                    </a>
                </div>
            </div>

            <div class="footer-bottom">
                <p class="footer-copy">&copy; 2026 PARFUMANTO. ALL RIGHTS RESERVED.</p>
                <div class="footer-legal">
                    <a href="<?php echo BASE_URL; ?>/privacy.php">PRIVACY POLICY</a>
                    <span aria-hidden="true">|</span>
                    <a href="<?php echo BASE_URL; ?>/terms.php">TERMS OF SERVICE</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Shared JavaScript Files -->
    <script src="<?php echo BASE_URL; ?>/js/main.js?v=<?php echo filemtime(__DIR__ . '/../js/main.js'); ?>"></script>
    <script src="<?php echo BASE_URL; ?>/js/cart.js"></script>
    <script src="<?php echo BASE_URL; ?>/js/validation.js"></script>
</body>
</html>
