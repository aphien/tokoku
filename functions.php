<?php
/**
 * TokoKu Theme Functions
 *
 * @package TokoKu
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


define( 'TOKOKU_VERSION', '4.0.1' );
define( 'TOKOKU_DIR', get_template_directory() );
define( 'TOKOKU_URI', get_template_directory_uri() );

/**
 * Normalisasi nomor WhatsApp ke format internasional wa.me (hanya digit, awalan 62).
 * Menerima input seperti "0812-3456-7890", "+62 812 3456 7890", atau "8123456789".
 *
 * @param string $raw Nomor mentah.
 * @return string Nomor bersih (contoh: 6281234567890) atau string kosong.
 */
function tokoku_normalize_wa( $raw ) {
    $wa = preg_replace( '/\D+/', '', (string) $raw );
    if ( '' === $wa ) {
        return '';
    }
    if ( 0 === strpos( $wa, '0' ) ) {
        $wa = '62' . substr( $wa, 1 );
    } elseif ( 0 === strpos( $wa, '8' ) ) {
        $wa = '62' . $wa;
    }
    return $wa;
}

/**
 * Nomor WhatsApp utama toko dari pengaturan admin (TokoKu → WhatsApp).
 * Satu-satunya sumber nomor tujuan untuk seluruh tombol WhatsApp tema.
 *
 * @return string
 */
function tokoku_get_wa_number() {
    $wa = tokoku_normalize_wa( get_theme_mod( 'tokoku_wa_number', '' ) );
    return '' !== $wa ? $wa : '6281234567890';
}

/**
 * URL wa.me lengkap ke nomor admin, opsional dengan pesan.
 *
 * @param string $text Pesan awal (opsional).
 * @return string
 */
function tokoku_get_wa_url( $text = '' ) {
    $url = 'https://wa.me/' . tokoku_get_wa_number();
    if ( '' !== $text ) {
        $url .= '?text=' . rawurlencode( $text );
    }
    return $url;
}

/**
 * Pengaturan Awal Tema (Theme Setup)
 * Fungsi ini dijalankan setelah tema diaktifkan. Berfungsi mendaftarkan fitur-fitur dasar tema
 * seperti dukungan thumbnail, title tag, menu navigasi, dan ukuran gambar kustom.
 */
function tokoku_setup() {
    load_theme_textdomain( 'tokoku', TOKOKU_DIR . '/languages' );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_image_size( 'tokoku-product-card', 400, 400, true );
    add_image_size( 'tokoku-product-large', 800, 800, true );
    add_image_size( 'tokoku-hero', 1920, 1080, true );

    register_nav_menus( array(
        'primary'      => esc_html__( 'Menu Utama', 'tokoku' ),
        'footer_about' => esc_html__( 'Menu Footer Tentang', 'tokoku' ),
        'footer_help'  => esc_html__( 'Menu Footer Bantuan', 'tokoku' ),
    ) );

    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
    add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 250, 'flex-height' => true, 'flex-width' => true ) );
    add_theme_support( 'align-wide' );
    add_theme_support( 'responsive-embeds' );
}
add_action( 'after_setup_theme', 'tokoku_setup' );

/**
 * Helper untuk menyusun parameter query Google Fonts v2
 */
if ( ! function_exists( 'tokoku_get_google_font_query' ) ) {
    function tokoku_get_google_font_query( $font ) {
        $font = trim( (string) $font );
        if ( empty( $font ) || in_array( $font, array( 'System Sans-Serif', 'System Serif', 'system-ui', 'serif', 'inherit', 'body' ), true ) ) {
            return '';
        }
        $family = str_replace( ' ', '+', $font );
        switch ( $font ) {
            case 'Bebas Neue':
            case 'Anton':
                return $family . ':wght@400';
            case 'Merriweather':
                return 'Merriweather:ital,wght@0,300;0,400;0,700;0,900;1,300;1,400;1,700';
            case 'Inter':
                return 'Inter:wght@400;500;600;700;800;900';
            case 'Playfair Display':
                return 'Playfair+Display:ital,wght@0,400;0,600;0,700;0,800;0,900;1,400;1,700';
            case 'Oswald':
                return 'Oswald:wght@400;500;600;700';
            case 'Cinzel':
                return 'Cinzel:wght@400;600;700;800;900';
            default:
                return $family . ':ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400';
        }
    }
}

/**
 * Memuat File CSS dan JavaScript
 * Fungsi ini digunakan untuk menghubungkan (enqueue) semua stylesheet dan script
 * yang dibutuhkan tema pada sisi frontend (tampilan publik). Termasuk Google Fonts,
 * style utama, script pencarian AJAX, dan WhatsApp.
 */
function tokoku_scripts() {
    // Google Fonts: Pairing Modern Kekinian (Plus Jakarta Sans untuk Heading/UI + Inter untuk Body/Baca)
    $google_fonts_url = 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap';
    wp_enqueue_style( 'tokoku-google-fonts', $google_fonts_url, array(), null );
    wp_enqueue_style( 'tokoku-font-awesome', TOKOKU_URI . '/assets/vendor/fontawesome/css/all.min.css', array(), '6.5.2' );
    wp_enqueue_style( 'tokoku-main-style', TOKOKU_URI . '/assets/css/main.css', array(), TOKOKU_VERSION );

    wp_enqueue_script( 'tokoku-main-js', TOKOKU_URI . '/assets/js/main.js', array(), TOKOKU_VERSION, true );
    wp_enqueue_script( 'tokoku-search-js', TOKOKU_URI . '/assets/js/search.js', array(), TOKOKU_VERSION, true );
    wp_enqueue_script( 'tokoku-whatsapp-js', TOKOKU_URI . '/assets/js/whatsapp.js', array(), TOKOKU_VERSION, true );

    if ( is_singular( 'produk' ) ) {
        wp_enqueue_style( 'tokoku-single-product-style', TOKOKU_URI . '/assets/css/single-product.css', array( 'tokoku-main-style' ), TOKOKU_VERSION );
        wp_enqueue_script( 'tokoku-single-product-js', TOKOKU_URI . '/assets/js/single-product.js', array(), TOKOKU_VERSION, true );
    }

    $default_wa_message = "Halo Admin,\n\nSaya ingin memesan produk berikut:\n\n👤 *Nama Pemesan :* {nama}\n📦 *Produk :* {produk}\n🏷️ *SKU :* {sku}\n📝 *Catatan :* {catatan}\n🔗 *Link Produk :* {link}\n\nMohon segera diproses. Terima kasih!";
    $wa_message         = get_theme_mod( 'tokoku_wa_message', $default_wa_message );

    $catalog_url = get_post_type_archive_link( 'produk' );
    if ( ! $catalog_url ) {
        $catalog_url = home_url( '/produk/' );
    }

    wp_localize_script( 'tokoku-search-js', 'tokokuSearch', array(
        'ajaxUrl'    => admin_url( 'admin-ajax.php', 'relative' ),
        'nonce'      => wp_create_nonce( 'tokoku_search_nonce' ),
        'homeUrl'    => home_url( '/' ),
        'catalogUrl' => esc_url( $catalog_url ),
        'themeUrl'   => get_template_directory_uri(),
    ) );

    wp_localize_script( 'tokoku-whatsapp-js', 'tokokuWA', array(
        'number'  => tokoku_get_wa_number(),
        'message' => $wa_message,
    ) );

    if ( is_post_type_archive( 'produk' ) || is_tax( 'kategori_produk' ) || is_tax( 'tag_produk' ) ) {
        wp_localize_script( 'tokoku-main-js', 'tokokuLoadMore', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php', 'relative' ),
            'action'  => 'tokoku_load_more_products',
        ) );
    }
}
add_action( 'wp_enqueue_scripts', 'tokoku_scripts' );

/**
 * Asynchronous Loading untuk Google Fonts & Font Awesome (Eliminasi Render-Blocking CSS)
 * serta Preload untuk Main Stylesheet guna mempercepat FCP & LCP.
 */
function tokoku_async_styles( $tag, $handle, $href, $media ) {
    if ( is_admin() ) return $tag;
    if ( 'tokoku-google-fonts' === $handle ) {
        return '<link rel="preload" as="style" href="' . esc_url( $href ) . '">' . "\n" .
               '<link rel="stylesheet" id="tokoku-google-fonts-css" href="' . esc_url( $href ) . '" media="print" onload="this.media=\'all\'">' . "\n" .
               '<noscript><link rel="stylesheet" href="' . esc_url( $href ) . '"></noscript>' . "\n";
    }
    if ( 'tokoku-font-awesome' === $handle ) {
        return '<link rel="stylesheet" id="tokoku-font-awesome-css" href="' . esc_url( $href ) . '" media="print" onload="this.media=\'all\'">' . "\n" .
               '<noscript><link rel="stylesheet" href="' . esc_url( $href ) . '"></noscript>' . "\n";
    }
    if ( 'tokoku-main-style' === $handle ) {
        return '<link rel="preload" as="style" href="' . esc_url( $href ) . '" fetchpriority="high">' . "\n" . $tag;
    }
    return $tag;
}
add_filter( 'style_loader_tag', 'tokoku_async_styles', 10, 4 );

/**
 * Defer Non-Critical Frontend JavaScript
 */
function tokoku_defer_scripts( $tag, $handle, $src ) {
    if ( is_admin() ) return $tag;
    $defer_handles = array( 'tokoku-main-js', 'tokoku-search-js', 'tokoku-whatsapp-js', 'tokoku-single-product-js', 'tokoku-pages-js' );
    if ( in_array( $handle, $defer_handles, true ) ) {
        if ( false === strpos( $tag, ' defer' ) ) {
            return str_replace( ' src=', ' defer src=', $tag );
        }
    }
    return $tag;
}
add_filter( 'script_loader_tag', 'tokoku_defer_scripts', 10, 3 );

/**
 * Pembersihan Aset Tidak Terpakai pada Frontend (Gutenberg Block CSS, Classic Styles, Dashicons)
 */
function tokoku_optimize_frontend_assets() {
    if ( ! is_admin() ) {
        wp_dequeue_style( 'wp-block-library' );
        wp_dequeue_style( 'wp-block-library-theme' );
        wp_dequeue_style( 'wc-blocks-style' );
        wp_dequeue_style( 'classic-theme-styles' );
        wp_dequeue_style( 'global-styles' );
        
        if ( ! is_user_logged_in() ) {
            wp_dequeue_style( 'dashicons' );
            wp_deregister_style( 'dashicons' );
        }
    }
}
add_action( 'wp_enqueue_scripts', 'tokoku_optimize_frontend_assets', 100 );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );

/**
 * Nonaktifkan Emoji WordPress untuk Mempercepat Loading Halaman
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

/**
 * Tipografi Global Berbasis Golden Ratio (Φ = 1.618)
 * Menyediakan hierarki skala font, line-height, dan weight yang harmonis,
 * sangat nyaman dibaca, serta optimal di perangkat Desktop maupun Mobile.
 */
function tokoku_typography_css() {
    ?>
    <style id="tokoku-typography-golden-ratio">
        :root {
            /* Modern Trendy Font Pairing: Plus Jakarta Sans (Display/UI) + Inter (Body/Reading) */
            --font-heading: 'Plus Jakarta Sans', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --font-body: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --font-sans: var(--font-body);
            --font-nav: var(--font-heading);
            --font-btn: var(--font-heading);
            --font-price: var(--font-heading);

            /* Fluid Responsive Typographic Scale (Web Desktop -> Mobile) */
            --fs-h1: clamp(1.85rem, 1.35rem + 2.2vw, 3rem);     /* ~30px mobile -> 48px desktop */
            --fs-h2: clamp(1.3rem, 1.05rem + 1.25vw, 1.85rem);  /* ~21px mobile -> 29.6px desktop */
            --fs-h3: clamp(1.125rem, 0.98rem + 0.75vw, 1.5rem); /* ~18px mobile -> 24px desktop */
            --fs-h4: clamp(1rem, 0.94rem + 0.35vw, 1.225rem);   /* ~16px mobile -> 19.6px desktop */
            --fs-h5: clamp(0.925rem, 0.88rem + 0.2vw, 1.0625rem);
            --fs-h6: clamp(0.8rem, 0.78rem + 0.12vw, 0.875rem);

            --fs-md: var(--fs-h4);
            --fs-lg: var(--fs-h3);
            --fs-xl: var(--fs-h2);
            --fs-xxl: var(--fs-h1);

            /* Body Text & Reading Scale (Optimal Legibility on Web & Mobile) */
            --font-size-base: 16px;
            --font-size-base-mobile: 15px;
            --fs-body: clamp(0.9375rem, 0.91rem + 0.16vw, 1rem); /* 15px mobile -> 16px desktop */
            --fs-base: var(--fs-body);
            --fs-sm: clamp(0.8125rem, 0.79rem + 0.1vw, 0.875rem); /* 13px -> 14px */
            --fs-xs: clamp(0.725rem, 0.7rem + 0.08vw, 0.78125rem); /* 11.6px -> 12.5px */
            --fs-2xs: 0.6875rem;

            /* UI & E-Commerce Scale */
            --fs-nav: 0.9375rem;          /* 15px */
            --fs-btn: 0.9375rem;          /* 15px */
            --fs-price-card: clamp(0.95rem, 0.9rem + 0.22vw, 1.0625rem);
            --fs-price-single: clamp(1.375rem, 1.18rem + 0.95vw, 1.85rem);
            --fs-footer: 0.875rem;        /* 14px */

            /* Crisp Modern Line Heights & Tracking */
            --lh-tight: 1.18;
            --lh-snug: 1.32;
            --lh-base: 1.62;
            --lh-relaxed: 1.75;
            --ls-heading: -0.025em;
            --ls-body: -0.006em;

            /* Font Weights */
            --fw-body: 400;
            --fw-heading: 700;
            --fw-btn: 600;
        }

        body {
            font-family: var(--font-body);
            font-size: var(--fs-body);
            font-weight: var(--fw-body);
            line-height: var(--lh-base);
            letter-spacing: var(--ls-body);
            font-optical-sizing: auto;
            font-feature-settings: 'cv02', 'cv03', 'cv04', 'cv11';
            color: var(--text);
            background-color: var(--bg);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            text-rendering: optimizeLegibility;
        }

        /* Headings - Modern Geometric Hierarchy & Optical Balance */
        h1, h2, h3, h4, h5, h6 {
            font-family: var(--font-heading);
            color: var(--text);
            margin-bottom: 0.58em;
            letter-spacing: var(--ls-heading);
            font-optical-sizing: auto;
        }

        h1, h2, h3 {
            text-wrap: balance;
        }

        p {
            text-wrap: pretty;
        }

        h1 {
            font-size: var(--fs-h1);
            font-weight: 800;
            line-height: var(--lh-tight);
            letter-spacing: -0.03em;
        }

        /* Product Title (h1.product-title) */
        h1.product-title,
        .single-product .product-title {
            font-size: clamp(1.05rem, 0.725rem + 1.4vw, 1.625rem) !important;
            line-height: 1.32;
            letter-spacing: -0.015em;
        }

        /* Product Card Title: Disesuaikan -3% lebih presisi dan fluid responsive */
        .product-card__title,
        .product-card__title a {
            font-size: clamp(0.96rem, 0.91rem + 0.18vw, 1.02rem) !important;
            line-height: 1.32;
        }

        @media (min-width: 769px) {
            .home .product-card__title,
            .home .product-card__title a {
                font-size: clamp(1.09rem, 1.04rem + 0.25vw, 1.165rem) !important;
            }
        }

        /* Button View All: Disesuaikan -5% dengan efek gradiasi satin halus selaras warna tema */
        .btn-view-all {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 12px !important;
            min-height: 49.5px !important;
            padding: 14px 36px !important;
            font-size: clamp(1rem, 0.95rem + 0.28vw, 1.09rem) !important;
            font-weight: 700 !important;
            letter-spacing: 0.02em !important;
            background-color: var(--primary, #007bff) !important;
            background-image: linear-gradient(135deg, var(--primary-light, #3b82f6) 0%, var(--primary, #007bff) 38%, var(--secondary, #0056b3) 72%, var(--primary, #007bff) 100%) !important;
            background-size: 220% 220% !important;
            color: #ffffff !important;
            border-radius: 50px !important;
            animation: viewAllGradientFlow 6s ease-in-out infinite alternate, viewAllAuraGlow 3.6s ease-in-out infinite !important;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.32), 0 8px 22px rgba(var(--primary-rgb, 0, 123, 255), 0.34) !important;
            position: relative !important;
            overflow: hidden !important;
            text-decoration: none !important;
            transition: transform 0.32s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.32s ease, filter 0.3s ease !important;
        }

        .btn-view-all svg,
        .btn-view-all .dashicons {
            width: 19px !important;
            height: 19px !important;
            stroke-width: 2.6 !important;
            flex-shrink: 0 !important;
            transition: transform 0.32s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
        }

        .btn-view-all:hover {
            transform: translateY(-3px) scale(1.03) !important;
            filter: brightness(1.06);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.42), 0 14px 32px rgba(var(--primary-rgb, 0, 123, 255), 0.48), 0 0 0 4px rgba(var(--primary-rgb, 0, 123, 255), 0.16) !important;
        }

        .btn-view-all:hover svg,
        .btn-view-all:hover .dashicons {
            transform: translateX(6px) !important;
        }

        /* WhatsApp Order Button ("Pesan Sekarang" di Kartu Produk): Diperkecil -2% dari ukuran sebelumnya */
        .btn-whatsapp-order {
            min-height: 42px !important;
            padding: 10px 17px !important;
            font-size: clamp(0.862rem, 0.823rem + 0.108vw, 0.892rem) !important;
            border-radius: 11px !important;
        }

        .btn-whatsapp-order svg {
            width: 18px !important;
            height: 18px !important;
        }

        /* Single Product CTA ("Pesan via WhatsApp"): Diperkecil -2% dari ukuran sebelumnya */
        .single-product .btn-contact-us,
        .btn-contact-us.btn-whatsapp-order {
            min-height: 52px !important;
            padding: 14px 28px !important;
            font-size: calc(var(--fs-base, 1rem) * 1.06) !important;
            border-radius: 14px !important;
        }

        @keyframes viewAllGradientFlow {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        @keyframes viewAllAuraGlow {
            0%, 100% {
                box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.32), 0 8px 22px rgba(var(--primary-rgb, 0, 123, 255), 0.34), 0 0 0 0 rgba(var(--primary-rgb, 0, 123, 255), 0.3);
            }
            50% {
                box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.36), 0 12px 28px rgba(var(--primary-rgb, 0, 123, 255), 0.44), 0 0 0 5px rgba(var(--primary-rgb, 0, 123, 255), 0.12);
            }
        }

        @media (max-width: 768px) {
            :root {
                /* Skala Heading Mobile Berpatokan pada H1 Saat Ini (~20px - 21px) */
                --fs-h1: clamp(1.17rem, 1.05rem + 0.5vw, 1.3rem);   /* Patokan H1: ~20px - 21px */
                --fs-h2: clamp(1.025rem, 0.95rem + 0.3vw, 1.125rem); /* Menyesuaikan H2: ~17px - 18px */
                --fs-h3: clamp(0.925rem, 0.88rem + 0.2vw, 1rem);     /* Menyesuaikan H3: ~15px - 16px */
                --fs-h4: clamp(0.85rem, 0.8rem + 0.15vw, 0.9rem);    /* Menyesuaikan H4: ~14px - 14.5px */
                --fs-h5: clamp(0.775rem, 0.75rem + 0.1vw, 0.825rem); /* Menyesuaikan H5: ~12.5px - 13.2px */
                --fs-h6: clamp(0.7rem, 0.68rem + 0.1vw, 0.75rem);    /* Menyesuaikan H6: ~11.2px - 12px */

                --fs-md: var(--fs-h4);
                --fs-lg: var(--fs-h3);
                --fs-xl: var(--fs-h2);
                --fs-xxl: var(--fs-h1);
            }

            h1 {
                font-size: var(--fs-h1) !important;
                line-height: 1.32;
            }

            /* Product Title (h1.product-title) Mengikuti Patokan Mobile H1 */
            h1.product-title,
            .single-product .product-title {
                font-size: var(--fs-h1) !important;
                line-height: 1.35;
            }

            h2,
            .section-title {
                font-size: var(--fs-h2) !important;
                line-height: 1.32;
            }

            h3 {
                font-size: var(--fs-h3) !important;
                line-height: 1.35;
            }

            /* Product Card Title Mobile (-3% lebih pas dan tidak overflow) */
            .product-card__title,
            .product-card__title a {
                font-size: clamp(0.92rem, 0.88rem + 0.15vw, 0.97rem) !important;
                line-height: 1.32;
            }

            h4 {
                font-size: var(--fs-h4) !important;
                line-height: 1.38;
            }

            h5 {
                font-size: var(--fs-h5) !important;
                line-height: 1.4;
            }

            h6 {
                font-size: var(--fs-h6) !important;
                line-height: 1.4;
            }

            /* Button View All Mobile (-5% disesuaikan proporsional) */
            .btn-view-all {
                min-height: 45.5px !important;
                padding: 12px 26px !important;
                font-size: 0.9rem !important;
                max-width: 304px !important;
            }

            .btn-view-all svg,
            .btn-view-all .dashicons {
                width: 17px !important;
                height: 17px !important;
            }

            /* WhatsApp Order Mobile (-2% dari ukuran sebelumnya) */
            .btn-whatsapp-order {
                min-height: 38px !important;
                padding: 7.5px 11px !important;
                font-size: 0.808rem !important;
                border-radius: 9.5px !important;
            }

            .btn-whatsapp-order svg {
                width: 14px !important;
                height: 14px !important;
            }

            .btn-sticky-order-elegant.btn-whatsapp-order,
            .btn-sticky-order-elegant .sticky-order-label {
                font-size: calc(var(--fs-sm) * 1.029) !important;
            }

            .btn-sticky-order-elegant.btn-whatsapp-order {
                min-height: 44px !important;
                height: 44px !important;
                padding: 0 16px !important;
                border-radius: 50px !important;
            }

            /* Mobile Body Clearance: Menjaga jarak pas di atas fixed bottom nav (64px) tanpa rongga berlebih */
            body {
                padding-bottom: calc(72px + env(safe-area-inset-bottom, 0px)) !important;
            }

            /* Section FAQ Mobile: Jarak proporsional dan rapi dengan Nav Bottom */
            .faq-section {
                padding-top: 40px !important;
                padding-bottom: 20px !important;
                margin-bottom: 0 !important;
            }

            /* Khusus Mobile: Hilangkan Site Footer agar Tampilan Lebih Clean */
            .site-footer {
                display: none !important;
            }

            /* Hilangkan Sidebar Help Card */
            .sidebar-help-card {
                display: none !important;
            }

            /* Jarak Archive Content & Layout pada Mobile */
            .archive-container {
                margin-bottom: 12px !important;
            }

            .archive-content {
                margin-bottom: 0 !important;
            }

            .archive-content .product-grid {
                margin-bottom: 8px !important;
            }

            .site-main,
            .product-archive,
            .default-page,
            .single-post-page,
            .jp-page {
                margin-bottom: 0 !important;
            }

            .no-products-found,
            .no-articles-found {
                padding: 36px 20px 16px !important;
                margin-bottom: 0 !important;
            }

            /* Khusus Mobile: Posts Pagination Modern Capsule Style (Jarak seimbang di atas Nav Bottom) */
            .pagination,
            .navigation.pagination,
            nav.pagination {
                display: flex !important;
                justify-content: center !important;
                align-items: center !important;
                width: 100% !important;
                margin: 20px auto 10px !important;
                padding: 0 10px !important;
                box-sizing: border-box !important;
                clear: both !important;
            }

            .pagination .nav-links,
            .navigation.pagination .nav-links {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                flex-wrap: nowrap !important;
                gap: 5px !important;
                max-width: 100% !important;
                overflow-x: auto !important;
                -webkit-overflow-scrolling: touch !important;
                scrollbar-width: none !important;
                padding: 6px 10px !important;
                border-radius: 50px !important;
                background: var(--card-bg, #ffffff) !important;
                border: 1.5px solid var(--border) !important;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08) !important;
            }

            .pagination .nav-links::-webkit-scrollbar,
            .navigation.pagination .nav-links::-webkit-scrollbar {
                display: none !important;
            }

            .pagination .page-numbers,
            .navigation.pagination .page-numbers {
                min-width: 38px !important;
                width: 38px !important;
                height: 38px !important;
                padding: 0 !important;
                border-radius: 50% !important;
                font-size: 13.5px !important;
                font-weight: 600 !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                line-height: 1 !important;
            }

            .pagination .prev.page-numbers span,
            .pagination .next.page-numbers span,
            .navigation.pagination .prev.page-numbers span,
            .navigation.pagination .next.page-numbers span {
                display: none !important;
            }

            .pagination .prev.page-numbers,
            .pagination .next.page-numbers,
            .navigation.pagination .prev.page-numbers,
            .navigation.pagination .next.page-numbers {
                min-width: 38px !important;
                width: 38px !important;
                height: 38px !important;
                padding: 0 !important;
                border-radius: 50% !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
            }

            .pagination .prev.page-numbers svg,
            .pagination .next.page-numbers svg,
            .navigation.pagination .prev.page-numbers svg,
            .navigation.pagination .next.page-numbers svg {
                width: 16px !important;
                height: 16px !important;
                margin: 0 !important;
                transform: none !important;
            }

            .pagination .page-numbers.dots,
            .navigation.pagination .page-numbers.dots {
                min-width: 20px !important;
                width: auto !important;
                height: auto !important;
                border-radius: 0 !important;
                padding: 0 2px !important;
            }
        }

        @media (max-width: 480px) {
            .product-card__title,
            .product-card__title a {
                font-size: clamp(0.86rem, 0.82rem + 0.12vw, 0.92rem) !important;
            }

            .btn-view-all {
                min-height: 43.5px !important;
                padding: 11px 22px !important;
                font-size: 0.85rem !important;
                max-width: 275px !important;
            }

            .btn-whatsapp-order {
                min-height: 36px !important;
                padding: 6.5px 10px !important;
                font-size: 0.741rem !important;
            }

            .btn-sticky-order-elegant.btn-whatsapp-order {
                min-height: 44px !important;
                height: 44px !important;
                padding: 0 14px !important;
                font-size: calc(var(--fs-sm) * 1.029) !important;
                border-radius: 50px !important;
            }

            .pagination .nav-links,
            .navigation.pagination .nav-links {
                gap: 4px !important;
                padding: 5px 8px !important;
            }

            .pagination .page-numbers,
            .navigation.pagination .page-numbers,
            .pagination .prev.page-numbers,
            .pagination .next.page-numbers,
            .navigation.pagination .prev.page-numbers,
            .navigation.pagination .next.page-numbers {
                min-width: 36px !important;
                width: 36px !important;
                height: 36px !important;
                font-size: 13px !important;
            }
        }

        h2 {
            font-size: var(--fs-h2);
            font-weight: 700;
            line-height: 1.22;
        }

        h3 {
            font-size: var(--fs-h3);
            font-weight: 700;
            line-height: var(--lh-snug);
        }

        h4 {
            font-size: var(--fs-h4);
            font-weight: 600;
            line-height: 1.35;
        }

        h5 {
            font-size: var(--fs-h5);
            font-weight: 600;
            line-height: 1.4;
        }

        h6 {
            font-size: var(--fs-h6);
            font-weight: 600;
            line-height: 1.4;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        /* Paragraphs - Optimal Eye Comfort with Golden Ratio Line Height */
        p {
            font-family: var(--font-body);
            font-weight: var(--fw-body);
            line-height: var(--lh-base);
            margin-bottom: 1.618em;
            color: var(--text);
        }

        p:last-child {
            margin-bottom: 0;
        }

        /* Navigation Links */
        .nav-link,
        .menu-item a,
        .tokoku-nav a,
        .navbar-nav a,
        .site-navigation a {
            font-family: var(--font-nav);
            font-size: var(--fs-nav);
            font-weight: 500;
        }

        /* Buttons & Actions */
        button,
        input[type="submit"],
        input[type="button"],
        .btn,
        .button {
            font-family: var(--font-btn);
            font-size: var(--fs-btn);
            font-weight: var(--fw-btn);
            letter-spacing: -0.01em;
        }

        /* Badges, Chips & Meta */
        .section-badge,
        .badge,
        .chip,
        .product-tag-pill,
        .specs-item-label,
        .specs-item-sku {
            font-family: var(--font-btn);
        }

        /* Product Prices in Grid / Cards */
        .product-card .price,
        .product-card .product-price,
        .product-card__price .price-current,
        .product-grid .price,
        .tokoku-product-price {
            font-family: var(--font-price);
            font-size: var(--fs-price-card) !important;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
        }

        /* Single Product Price */
        .single-product .product-price-display,
        .single-product .summary .price,
        .product-detail-price {
            font-family: var(--font-price);
            font-size: var(--fs-price-single) !important;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.025em;
        }

        /* Footer Text */
        .site-footer,
        .site-footer p,
        .tokoku-footer-copyright {
            font-size: var(--fs-footer);
            line-height: var(--lh-base);
        }

        /* WordPress Screen Reader Text Accessibility */
        .screen-reader-text {
            border: 0;
            clip: rect(1px, 1px, 1px, 1px);
            -webkit-clip-path: inset(50%);
            clip-path: inset(50%);
            height: 1px;
            margin: -1px;
            overflow: hidden;
            padding: 0;
            position: absolute !important;
            width: 1px;
            word-wrap: normal !important;
        }
    </style>
    <?php
}
add_action( 'wp_head', 'tokoku_typography_css', 100 );

/**
 * Mendaftarkan Area Widget
 * Mendefinisikan area di mana pengguna bisa menambahkan widget, seperti
 * Sidebar utama dan dua area di bagian Footer.
 */
function tokoku_widgets_init() {
    register_sidebar( array( 'name' => 'Sidebar', 'id' => 'sidebar-1', 'before_widget' => '<section id="%1$s" class="widget %2$s">', 'after_widget' => '</section>', 'before_title' => '<h3 class="widget-title">', 'after_title' => '</h3>' ) );
    register_sidebar( array( 'name' => 'Footer Widget 1', 'id' => 'footer-1', 'before_widget' => '<div id="%1$s" class="widget %2$s">', 'after_widget' => '</div>', 'before_title' => '<h4 class="widget-title">', 'after_title' => '</h4>' ) );
    register_sidebar( array( 'name' => 'Footer Widget 2', 'id' => 'footer-2', 'before_widget' => '<div id="%1$s" class="widget %2$s">', 'after_widget' => '</div>', 'before_title' => '<h4 class="widget-title">', 'after_title' => '</h4>' ) );
}
add_action( 'widgets_init', 'tokoku_widgets_init' );

// Include required files
require_once TOKOKU_DIR . '/includes/icons.php';
require_once TOKOKU_DIR . '/includes/custom-post-type.php';
require_once TOKOKU_DIR . '/includes/meta-boxes.php';
require_once TOKOKU_DIR . '/includes/customizer.php';
require_once TOKOKU_DIR . '/includes/admin-page.php';
require_once TOKOKU_DIR . '/includes/ajax-search.php';
require_once TOKOKU_DIR . '/includes/seo.php';
require_once TOKOKU_DIR . '/includes/taxonomy-meta.php';
require_once TOKOKU_DIR . '/includes/page-templates.php';

// TokoKu Bulk Product Editor (Standar Plugin / Bundled Module)
$tokoku_active_plugins = (array) get_option( 'active_plugins', array() );
if ( ! defined( 'TOKOKU_BULK_EDITOR_VERSION' ) && ! in_array( 'tokoku-bulk-editor/tokoku-bulk-editor.php', $tokoku_active_plugins, true ) && file_exists( TOKOKU_DIR . '/tokoku-bulk-editor/tokoku-bulk-editor.php' ) ) {
    require_once TOKOKU_DIR . '/tokoku-bulk-editor/tokoku-bulk-editor.php';
}

/**
 * Menambahkan teks hak cipta/kredit di bagian bawah halaman Admin WordPress.
 */
function tokoku_admin_footer_credit( $text ) {
    return 'Theme <span style="font-weight:bold;color:#007bff;">TokoKu</span> by <a href="https://github.com/aphien" target="_blank" style="text-decoration:none;font-weight:bold;">TokoKu Team</a>';
}
add_filter( 'admin_footer_text', 'tokoku_admin_footer_credit' );

/**
 * TokoKu Dashboard Widget di Halaman Utama Admin (Dashboard)
 */
function tokoku_add_dashboard_widgets() {
    wp_add_dashboard_widget(
        'tokoku_dashboard_widget',
        '⚡ TokoKu Store Dashboard & Ringkasan Toko',
        'tokoku_dashboard_widget_render'
    );
}
add_action( 'wp_dashboard_setup', 'tokoku_add_dashboard_widgets' );

function tokoku_admin_global_assets( $hook ) {
    if ( 'index.php' === $hook ) {
        wp_enqueue_style( 'tokoku-admin-css', TOKOKU_URI . '/assets/css/admin.css', array(), TOKOKU_VERSION );
    }
}
add_action( 'admin_enqueue_scripts', 'tokoku_admin_global_assets' );

function tokoku_dashboard_widget_render() {
    $count_produk   = wp_count_posts( 'produk' ) ? (int) wp_count_posts( 'produk' )->publish : 0;
    $count_kategori = (int) wp_count_terms( array( 'taxonomy' => 'kategori_produk', 'hide_empty' => false ) );
    $count_posts    = wp_count_posts( 'post' ) ? (int) wp_count_posts( 'post' )->publish : 0;
    $wa_number      = tokoku_get_wa_number();
    $wa_link        = tokoku_get_wa_url();
    ?>
    <div class="tokoku-dash-widget">
        <div class="tokoku-dash-header">
            <div class="tokoku-dash-title">
                <span class="tokoku-dash-header-icon">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M20 4H4v2h16V4zm1 10v-2l-1-5H4l-1 5v2h1v6h10v-6h4v6h2v-6h1zm-9 4H6v-4h6v4z"/></svg>
                </span>
                <div class="tokoku-dash-title-text">
                    <strong><?php esc_html_e( 'TokoKu Store Hub', 'tokoku' ); ?></strong>
                    <span class="tokoku-dash-subhead"><?php esc_html_e( 'Ringkasan katalog & pintasan menu pengaturan toko', 'tokoku' ); ?></span>
                </div>
            </div>
            <div class="tokoku-dash-version-pill">
                <span class="tokoku-status-dot"></span>
                <span>v<?php echo esc_html( TOKOKU_VERSION ); ?></span>
            </div>
        </div>

        <div class="tokoku-dash-stats">
            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=produk' ) ); ?>" class="tokoku-dash-stat-card stat-blue">
                <div class="tokoku-dash-stat-icon blue">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M19 5v14H5V5h14m0-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-4.86 8.86l-3 3.87L9 13.14 6 17h12l-3.86-5.14z"/></svg>
                </div>
                <div class="tokoku-dash-stat-info">
                    <span class="tokoku-dash-stat-num"><?php echo esc_html( number_format_i18n( $count_produk ) ); ?></span>
                    <span class="tokoku-dash-stat-label"><?php esc_html_e( 'Produk Aktif', 'tokoku' ); ?></span>
                </div>
            </a>

            <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=kategori_produk&post_type=produk' ) ); ?>" class="tokoku-dash-stat-card stat-amber">
                <div class="tokoku-dash-stat-icon amber">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M21.41 11.58l-9-9C12.05 2.22 11.55 2 11 2H4c-1.1 0-2 .9-2 2v7c0 .55.22 1.05.59 1.42l9 9c.36.36.86.58 1.41.58.55 0 1.05-.22 1.41-.59l7-7c.37-.36.59-.86.59-1.41 0-.55-.23-1.06-.59-1.42zM5.5 7C4.67 7 4 6.33 4 5.5S4.67 4 5.5 4 7 4.67 7 5.5 6.33 7 5.5 7z"/></svg>
                </div>
                <div class="tokoku-dash-stat-info">
                    <span class="tokoku-dash-stat-num"><?php echo esc_html( number_format_i18n( $count_kategori ) ); ?></span>
                    <span class="tokoku-dash-stat-label"><?php esc_html_e( 'Kategori', 'tokoku' ); ?></span>
                </div>
            </a>

            <a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="tokoku-dash-stat-card stat-purple">
                <div class="tokoku-dash-stat-icon purple">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>
                </div>
                <div class="tokoku-dash-stat-info">
                    <span class="tokoku-dash-stat-num"><?php echo esc_html( number_format_i18n( $count_posts ) ); ?></span>
                    <span class="tokoku-dash-stat-label"><?php esc_html_e( 'Artikel Blog', 'tokoku' ); ?></span>
                </div>
            </a>

            <a href="<?php echo esc_url( $wa_link ); ?>" target="_blank" rel="noopener noreferrer" class="tokoku-dash-stat-card stat-green">
                <div class="tokoku-dash-stat-icon green">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2zm.01 1.67c2.2 0 4.26.86 5.82 2.42a8.225 8.225 0 0 1 2.41 5.83c0 4.54-3.7 8.24-8.24 8.24-1.48 0-2.93-.4-4.2-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.196 8.196 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.24-8.24zm4.52 11.66c-.25-.13-1.47-.72-1.7-.81-.23-.08-.39-.13-.56.13-.17.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.13-1.06-.39-2.02-1.25-.75-.67-1.26-1.5-1.4-1.75-.15-.25-.02-.39.11-.51.11-.11.25-.29.37-.43.13-.15.17-.25.25-.42.08-.17.04-.31-.02-.44-.06-.13-.56-1.35-.77-1.85-.2-.49-.41-.42-.56-.43h-.48c-.17 0-.44.06-.67.31-.23.25-.88.86-.88 2.1 0 1.24.9 2.44 1.03 2.61.13.17 1.77 2.7 4.29 3.79.6.26 1.07.41 1.43.53.6.19 1.15.16 1.58.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.15-1.18-.07-.11-.23-.17-.48-.29z"/></svg>
                </div>
                <div class="tokoku-dash-stat-info">
                    <span class="tokoku-dash-stat-num"><?php echo esc_html( $wa_number ); ?></span>
                    <span class="tokoku-dash-stat-label"><?php esc_html_e( 'WhatsApp CS', 'tokoku' ); ?></span>
                </div>
            </a>
        </div>

        <div class="tokoku-dash-section-label"><?php esc_html_e( 'Menu Pintasan Cepat Admin', 'tokoku' ); ?></div>
        <div class="tokoku-dash-menu-grid">
            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=produk' ) ); ?>" class="tokoku-dash-menu-item is-primary">
                <span class="dashicons dashicons-plus-alt2"></span>
                <span class="tokoku-dash-menu-text">
                    <strong><?php esc_html_e( 'Tambah Produk', 'tokoku' ); ?></strong>
                    <small><?php esc_html_e( 'Input katalog baru', 'tokoku' ); ?></small>
                </span>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tokoku-settings&tab=tab-appearance' ) ); ?>" class="tokoku-dash-menu-item">
                <span class="dashicons dashicons-art"></span>
                <span class="tokoku-dash-menu-text">
                    <strong><?php esc_html_e( 'Warna & Tampilan', 'tokoku' ); ?></strong>
                    <small><?php esc_html_e( 'Tema & Dark Mode', 'tokoku' ); ?></small>
                </span>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tokoku-settings&tab=tab-page-about' ) ); ?>" class="tokoku-dash-menu-item">
                <span class="dashicons dashicons-building"></span>
                <span class="tokoku-dash-menu-text">
                    <strong><?php esc_html_e( 'Tentang Kami', 'tokoku' ); ?></strong>
                    <small><?php esc_html_e( 'Profil & Visi Misi', 'tokoku' ); ?></small>
                </span>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tokoku-settings&tab=tab-contact' ) ); ?>" class="tokoku-dash-menu-item">
                <span class="dashicons dashicons-location-alt"></span>
                <span class="tokoku-dash-menu-text">
                    <strong><?php esc_html_e( 'Kontak & Workshop', 'tokoku' ); ?></strong>
                    <small><?php esc_html_e( 'Alamat, CRO & FAQ', 'tokoku' ); ?></small>
                </span>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tokoku-settings&tab=tab-seo' ) ); ?>" class="tokoku-dash-menu-item">
                <span class="dashicons dashicons-chart-line"></span>
                <span class="tokoku-dash-menu-text">
                    <strong><?php esc_html_e( 'SEO & Schema', 'tokoku' ); ?></strong>
                    <small><?php esc_html_e( 'Google Rich Results', 'tokoku' ); ?></small>
                </span>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tokoku-settings&tab=tab-slider' ) ); ?>" class="tokoku-dash-menu-item">
                <span class="dashicons dashicons-images-alt2"></span>
                <span class="tokoku-dash-menu-text">
                    <strong><?php esc_html_e( 'Banner Slider', 'tokoku' ); ?></strong>
                    <small><?php esc_html_e( 'Promo beranda', 'tokoku' ); ?></small>
                </span>
            </a>
        </div>

        <div class="tokoku-dash-actions">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tokoku-settings' ) ); ?>" class="tokoku-dash-btn primary">
                <span class="dashicons dashicons-admin-generic"></span>
                <span class="tokoku-btn-text"><?php esc_html_e( 'Semua Pengaturan', 'tokoku' ); ?></span>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tokoku-settings&tab=tab-update' ) ); ?>" class="tokoku-dash-btn secondary">
                <span class="dashicons dashicons-update"></span>
                <span class="tokoku-btn-text"><?php esc_html_e( 'Cek Pembaruan', 'tokoku' ); ?></span>
            </a>
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer" class="tokoku-dash-btn secondary">
                <span class="dashicons dashicons-external"></span>
                <span class="tokoku-btn-text"><?php esc_html_e( 'Lihat Website', 'tokoku' ); ?></span>
            </a>
        </div>
    </div>
    <?php
}

/**
 * Menambahkan kelas CSS tambahan pada tag <body>.
 * Berguna untuk menargetkan gaya CSS berdasarkan mode (dark/light) atau jenis halaman (single/archive).
 */
function tokoku_body_classes( $classes ) {
    $cookie_mode = isset( $_COOKIE['tokoku_theme'] ) ? sanitize_key( wp_unslash( $_COOKIE['tokoku_theme'] ) ) : '';
    if ( in_array( $cookie_mode, array( 'dark', 'light' ), true ) ) {
        $active_mode = $cookie_mode;
    } else {
        $default_mode = get_theme_mod( 'tokoku_default_mode', 'dark' );
        $active_mode  = ( 'light' === $default_mode ) ? 'light' : 'dark';
    }
    $classes[] = 'theme-' . $active_mode;
    if ( is_singular( 'produk' ) ) $classes[] = 'single-product-page';
    if ( is_post_type_archive( 'produk' ) || is_tax( 'kategori_produk' ) || is_tax( 'tag_produk' ) ) $classes[] = 'product-archive-page';
    return $classes;
}
add_filter( 'body_class', 'tokoku_body_classes' );

/**
 * Modify archive title
 */
function tokoku_archive_title( $title ) {
    if ( is_post_type_archive( 'produk' ) ) return __( 'Semua Produk', 'tokoku' );
    if ( is_tax( 'kategori_produk' ) || is_tax( 'tag_produk' ) ) return single_term_title( '', false );
    return $title;
}
add_filter( 'get_the_archive_title', 'tokoku_archive_title' );

// Custom excerpt
add_filter( 'excerpt_length', function( $l ) { return is_admin() ? $l : 20; } );
add_filter( 'excerpt_more', function() { return '&hellip;'; } );

// Disable Gutenberg Editor
add_filter( 'use_block_editor_for_post', '__return_false', 10 );
add_filter( 'use_block_editor_for_post_type', '__return_false', 10 );


/**
 * Modifikasi Query Produk
 * Mengatur jumlah produk yang ditampilkan per halaman (60 produk) 
 * dan fitur pengurutan (sorting) berdasarkan harga, tanggal, atau nama.
 */
function tokoku_modify_product_query( $query ) {
    if ( is_admin() || ! $query->is_main_query() ) return;
    
    $is_product_search = $query->is_search() && isset( $_GET['post_type'] ) && $_GET['post_type'] === 'produk';
    
    if ( ! is_post_type_archive( 'produk' ) && ! is_tax( 'kategori_produk' ) && ! is_tax( 'tag_produk' ) && ! $is_product_search ) return;

    $query->set( 'posts_per_page', 60 );
    $orderby = isset( $_GET['orderby'] ) ? sanitize_text_field( $_GET['orderby'] ) : 'terbaru';

    switch ( $orderby ) {
        case 'termurah':
            $query->set( 'meta_key', '_produk_harga' );
            $query->set( 'orderby', 'meta_value_num' );
            $query->set( 'order', 'ASC' );
            break;
        case 'termahal':
            $query->set( 'meta_key', '_produk_harga' );
            $query->set( 'orderby', 'meta_value_num' );
            $query->set( 'order', 'DESC' );
            break;
        case 'nama':
            $query->set( 'orderby', 'title' );
            $query->set( 'order', 'ASC' );
            break;
        default:
            $query->set( 'orderby', 'date' );
            $query->set( 'order', 'DESC' );
    }
}
add_action( 'pre_get_posts', 'tokoku_modify_product_query' );

/**
 * AJAX Handler: Load More Produk pada Halaman Katalog Produk (Arsip, Kategori & Tag)
 */
function tokoku_ajax_load_more_products() {
    $paged    = isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 2;
    $per_page = isset( $_POST['per_page'] ) ? absint( $_POST['per_page'] ) : 60;
    if ( $per_page < 1 || $per_page > 60 ) {
        $per_page = 60;
    }

    $orderby  = isset( $_POST['orderby'] ) ? sanitize_key( wp_unslash( $_POST['orderby'] ) ) : 'terbaru';
    $taxonomy = isset( $_POST['taxonomy'] ) ? sanitize_key( wp_unslash( $_POST['taxonomy'] ) ) : '';
    $term_id  = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0;

    $args = array(
        'post_type'           => 'produk',
        'post_status'         => 'publish',
        'posts_per_page'      => $per_page,
        'paged'               => $paged,
        'ignore_sticky_posts' => true,
    );

    if ( $term_id > 0 && in_array( $taxonomy, array( 'kategori_produk', 'tag_produk' ), true ) ) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => $taxonomy,
                'field'    => 'term_id',
                'terms'    => $term_id,
            ),
        );
    }

    switch ( $orderby ) {
        case 'termurah':
            $args['meta_key'] = '_produk_harga';
            $args['orderby']  = 'meta_value_num';
            $args['order']    = 'ASC';
            break;
        case 'termahal':
            $args['meta_key'] = '_produk_harga';
            $args['orderby']  = 'meta_value_num';
            $args['order']    = 'DESC';
            break;
        case 'nama':
            $args['orderby'] = 'title';
            $args['order']   = 'ASC';
            break;
        default:
            $args['orderby'] = 'date';
            $args['order']   = 'DESC';
            break;
    }

    $query = new WP_Query( $args );

    ob_start();
    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            get_template_part( 'template-parts/product-card' );
        }
    }
    $html = ob_get_clean();
    wp_reset_postdata();

    $max_pages = (int) $query->max_num_pages;

    wp_send_json_success( array(
        'html'      => $html,
        'page'      => $paged,
        'max_pages' => $max_pages,
        'loaded'    => (int) $query->post_count,
        'total'     => (int) $query->found_posts,
        'has_more'  => $paged < $max_pages,
    ) );
}
add_action( 'wp_ajax_tokoku_load_more_products', 'tokoku_ajax_load_more_products' );
add_action( 'wp_ajax_nopriv_tokoku_load_more_products', 'tokoku_ajax_load_more_products' );

/**
 * ====================================================
 * SECURITY HARDENING
 * ====================================================
 */

/**
 * Menyembunyikan Versi WordPress dari elemen <head>
 * Ini penting untuk keamanan agar penyerang tidak mudah mengetahui versi WP yang digunakan.
 */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

function tokoku_remove_wp_version_strings( $src ) {
    if ( false !== strpos( $src, 'ver=' . get_bloginfo( 'version' ) ) ) {
        $src = remove_query_arg( 'ver', $src );
    }
    return $src;
}
add_filter( 'style_loader_src', 'tokoku_remove_wp_version_strings', 999 );
add_filter( 'script_loader_src', 'tokoku_remove_wp_version_strings', 999 );

/**
 * Menambahkan Header Keamanan (Security Headers)
 * Berguna untuk melindungi situs dari Clickjacking, XSS, dan serangan sniffing tipe konten.
 * Hanya diaplikasikan pada frontend (bukan di dalam dashboard admin).
 */
function tokoku_add_security_headers() {
    if ( ! is_admin() ) {
        header( 'X-Content-Type-Options: nosniff' );
        header( 'X-Frame-Options: SAMEORIGIN' );
        header( 'X-XSS-Protection: 1; mode=block' );
        header( 'Referrer-Policy: strict-origin-when-cross-origin' );
    }
}
add_action( 'send_headers', 'tokoku_add_security_headers' );

/**
 * Menonaktifkan XML-RPC
 * Mencegah serangan DDoS dan brute-force yang sering memanfaatkan file xmlrpc.php.
 */
add_filter( 'xmlrpc_enabled', '__return_false' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );

/**
 * Menonaktifkan Editor File di Dashboard Admin
 * Mencegah admin mengubah file plugin atau tema secara langsung dari dashboard,
 * mengamankan kode jika sewaktu-waktu akun admin diretas.
 */
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
    define( 'DISALLOW_FILE_EDIT', true );
}

/**
 * Membuat Manifest PWA Dinamis
 * Menyediakan file manifest.json agar situs dapat diinstal sebagai Progressive Web App (PWA) di perangkat seluler.
 */
function tokoku_generate_manifest() {
    header( 'Content-Type: application/manifest+json' );
    $icon_192 = get_site_icon_url( 192 );
    $icon_512 = get_site_icon_url( 512 );
    
    if ( ! $icon_192 ) $icon_192 = TOKOKU_URI . '/assets/images/icon-192x192.png';
    if ( ! $icon_512 ) $icon_512 = TOKOKU_URI . '/assets/images/icon-512x512.png';

    $manifest = array(
        'name'             => get_bloginfo( 'name' ),
        'short_name'       => get_bloginfo( 'name' ),
        'description'      => get_bloginfo( 'description' ),
        'start_url'        => '/',
        'display'          => 'standalone',
        'background_color' => '#ffffff',
        'theme_color'      => '#ffffff',
        'orientation'      => 'portrait',
        'icons'            => array(
            array(
                'src'   => $icon_192,
                'sizes' => '192x192',
                'type'  => 'image/png'
            ),
            array(
                'src'   => $icon_512,
                'sizes' => '512x512',
                'type'  => 'image/png'
            )
        )
    );
    
    echo wp_json_encode( $manifest );
    exit;
}
add_action( 'wp_ajax_tokoku_manifest', 'tokoku_generate_manifest' );
add_action( 'wp_ajax_nopriv_tokoku_manifest', 'tokoku_generate_manifest' );

/**
 * Mendapatkan HTML Ikon Kategori Produk
 *
 * Mengambil ikon attachment yang diunggah di term meta 'tokoku_kategori_icon'.
 * Jika belum ada, menyediakan fallback vektor SVG tematik modern.
 *
 * @param int $term_id
 * @param int $size
 * @return string HTML
 */
function tokoku_get_category_icon_html( $term_id = 0, $size = 20 ) {
    if ( $term_id ) {
        $icon_id = get_term_meta( $term_id, 'tokoku_kategori_icon', true );
        if ( $icon_id ) {
            $icon_url = wp_get_attachment_image_url( $icon_id, 'thumbnail' );
            if ( $icon_url ) {
                return '<img src="' . esc_url( $icon_url ) . '" class="pill-icon-img" width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" alt="" loading="lazy" decoding="async">';
            }
        }
        
        $term = get_term( $term_id, 'kategori_produk' );
        $slug = ( $term && ! is_wp_error( $term ) ) ? $term->slug : '';
        
        if ( strpos( $slug, 'plakat' ) !== false ) {
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path></svg>';
        } elseif ( strpos( $slug, 'souvenir' ) !== false ) {
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 12 20 22 4 22 4 12"></polyline><rect x="2" y="7" width="20" height="5"></rect><line x1="12" y1="22" x2="12" y2="7"></line><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"></path><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"></path></svg>';
        } elseif ( strpos( $slug, 'trophy' ) !== false || strpos( $slug, 'piala' ) !== false ) {
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path><path d="M4 22h16"></path><path d="M10 14.66V17c0 .55-.45 1-1 1H8c-.55 0-1 .45-1 1v1h10v-1c0-.55-.45-1-1-1h-1c-.55 0-1-.45-1-1v-2.34"></path><path d="M6 4h12v7a6 6 0 0 1-12 0V4z"></path></svg>';
        } elseif ( strpos( $slug, 'vandel' ) !== false || strpos( $slug, 'kayu' ) !== false ) {
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="7"></circle><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline></svg>';
        } elseif ( strpos( $slug, 'medali' ) !== false || strpos( $slug, 'medal' ) !== false ) {
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="6"></circle><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"></path></svg>';
        }
    }
    
    // Default fallback icon
    return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>';
}

/**
 * Sanitasi Tag SVG untuk Keamanan Admin
 */
function tokoku_sanitize_svg( $svg ) {
    if ( empty( $svg ) ) {
        return '';
    }
    $allowed_tags = array(
        'svg' => array(
            'class'           => true,
            'aria-hidden'     => true,
            'aria-label'      => true,
            'role'            => true,
            'viewbox'         => true,
            'width'           => true,
            'height'          => true,
            'fill'            => true,
            'stroke'          => true,
            'stroke-width'    => true,
            'stroke-linecap'  => true,
            'stroke-linejoin' => true,
            'xmlns'           => true,
        ),
        'g' => array(
            'fill'   => true,
            'stroke' => true,
        ),
        'path' => array(
            'd'               => true,
            'fill'            => true,
            'stroke'          => true,
            'stroke-width'    => true,
            'stroke-linecap'  => true,
            'stroke-linejoin' => true,
        ),
        'circle' => array(
            'cx'           => true,
            'cy'           => true,
            'r'            => true,
            'fill'         => true,
            'stroke'       => true,
            'stroke-width' => true,
        ),
        'rect' => array(
            'x'            => true,
            'y'            => true,
            'width'        => true,
            'height'       => true,
            'rx'           => true,
            'ry'           => true,
            'fill'         => true,
            'stroke'       => true,
            'stroke-width' => true,
        ),
        'line' => array(
            'x1'           => true,
            'y1'           => true,
            'x2'           => true,
            'y2'           => true,
            'stroke'       => true,
            'stroke-width' => true,
            'stroke-linecap' => true,
        ),
        'polyline' => array(
            'points'          => true,
            'fill'            => true,
            'stroke'          => true,
            'stroke-width'    => true,
            'stroke-linecap'  => true,
            'stroke-linejoin' => true,
        ),
        'polygon' => array(
            'points'          => true,
            'fill'            => true,
            'stroke'          => true,
            'stroke-width'    => true,
            'stroke-linecap'  => true,
            'stroke-linejoin' => true,
        ),
    );
    return wp_kses( $svg, $allowed_tags );
}

/**
 * Render Ikon Lead Time Bar Halaman Produk
 */
function tokoku_get_lead_time_icon_html( $size = 20 ) {
    $custom_img = get_theme_mod( 'tokoku_lead_time_icon_img' );
    if ( ! empty( $custom_img ) ) {
        return '<img src="' . esc_url( $custom_img ) . '" alt="" width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" style="object-fit:contain; display:block;">';
    }

    $custom_svg = get_theme_mod( 'tokoku_lead_time_icon_svg' );
    if ( ! empty( $custom_svg ) ) {
        return tokoku_sanitize_svg( $custom_svg );
    }

    $preset = get_theme_mod( 'tokoku_lead_time_icon', 'clock' );
    switch ( $preset ) {
        case 'lightning':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>';
        case 'truck':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>';
        case 'calendar':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>';
        case 'shield':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>';
        case 'award':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"></circle><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline></svg>';
        case 'star':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>';
        case 'clock':
        default:
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>';
    }
}

/**
 * Render Ikon Trust Badge Halaman Produk
 */
function tokoku_get_trust_badge_icon_html( $index = 1, $size = 20 ) {
    $custom_img = get_theme_mod( "tokoku_trust_badge_icon_img_{$index}" );
    if ( ! empty( $custom_img ) ) {
        return '<img src="' . esc_url( $custom_img ) . '" alt="" width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" style="object-fit:contain; display:block;">';
    }

    $custom_svg = get_theme_mod( "tokoku_trust_badge_icon_svg_{$index}" );
    if ( ! empty( $custom_svg ) ) {
        return tokoku_sanitize_svg( $custom_svg );
    }

    // Default presets for each badge index
    $default_presets = array(
        1 => 'design',
        2 => 'shield',
        3 => 'lightning',
        4 => 'craftsman',
    );
    $default_preset = isset( $default_presets[$index] ) ? $default_presets[$index] : 'design';
    $preset = get_theme_mod( "tokoku_trust_badge_icon_{$index}", $default_preset );

    switch ( $preset ) {
        case 'design':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>';
        case 'shield':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 12 11 14 15 10"></polyline></svg>';
        case 'lightning':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>';
        case 'craftsman':
        case 'factory':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-4"></path><path d="M9 9v.01"></path><path d="M9 13v.01"></path><path d="M9 17v.01"></path></svg>';
        case 'award':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"></circle><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline></svg>';
        case 'check':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>';
        case 'heart':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>';
        case 'box':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="21 8 21 21 3 21 3 8"></polyline><line x1="1" y1="3" x2="23" y2="3"></line><line x1="10" y1="12" x2="14" y2="12"></line></svg>';
        case 'thumbs-up':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path></svg>';
        case 'star':
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>';
        default:
            return '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>';
    }
}

/**
 * ==========================================================================
 * WEBP IMAGE UPLOAD & OPTIMIZATION SUPPORT (CORE WEB VITALS BOOST)
 * ==========================================================================
 */

/**
 * Aktifkan dukungan upload file WebP di Media Library WordPress
 */
function tokoku_enable_webp_upload( $mimes ) {
    $mimes['webp'] = 'image/webp';
    return $mimes;
}
add_filter( 'upload_mimes', 'tokoku_enable_webp_upload' );

/**
 * Pastikan WordPress dapat menghasilkan dan menampilkan thumbnail WebP
 */
function tokoku_webp_is_displayable( $result, $path ) {
    if ( false === $result ) {
        $displayable_image_types = array( IMAGETYPE_WEBP );
        $info = @getimagesize( $path );
        if ( ! empty( $info ) && in_array( $info[2], $displayable_image_types, true ) ) {
            $result = true;
        }
    }
    return $result;
}
add_filter( 'file_is_displayable_image', 'tokoku_webp_is_displayable', 10, 2 );

/**
 * Optimasi rasio kompresi gambar WordPress (85% optimal untuk PageSpeed & ketajaman foto)
 */
add_filter( 'wp_editor_set_quality', function( $quality ) {
    return 85;
} );

/**
 * Otomatis tambahkan atribut decoding="async" pada semua gambar WordPress untuk render non-blocking
 */
function tokoku_add_decoding_async_attribute( $attr ) {
    if ( ! isset( $attr['decoding'] ) ) {
        $attr['decoding'] = 'async';
    }
    return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'tokoku_add_decoding_async_attribute' );

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * TOKOKU LIVE PREVIEW HANDLER (AUTHENTIC STUDIO IFRAME)
 * Menampilkan preview asli website pada panel admin Theme Options
 * ═══════════════════════════════════════════════════════════════════════════
 */
add_action( 'init', function() {
    if ( ! empty( $_GET['tokoku_preview'] ) ) {
        // Sembunyikan WordPress Admin Bar di dalam iframe pratinjau
        add_filter( 'show_admin_bar', '__return_false' );
    }
} );

add_action( 'send_headers', function() {
    if ( ! empty( $_GET['tokoku_preview'] ) ) {
        // Izinkan iframe SAMEORIGIN dari domain yang sama
        header( 'X-Frame-Options: SAMEORIGIN' );
    }
} );

add_action( 'wp_head', function() {
    if ( ! empty( $_GET['tokoku_preview'] ) ) :
        ?>
        <style id="tokoku-live-preview-base">
            #wpadminbar { display: none !important; }
            html { margin-top: 0 !important; }
            html, body { -webkit-overflow-scrolling: touch; }
        </style>
        <script id="tokoku-live-preview-bridge">
            (function() {
                // Sinkronisasi realtime CSS dari Theme Options Studio via postMessage
                window.addEventListener('message', function(e) {
                    if (!e.data || typeof e.data !== 'object') return;

                    if (e.data.action === 'tokoku_live_preview_css') {
                        var styleEl = document.getElementById('tokoku-live-preview-injected');
                        if (!styleEl) {
                            styleEl = document.createElement('style');
                            styleEl.id = 'tokoku-live-preview-injected';
                            document.head.appendChild(styleEl);
                        }
                        styleEl.textContent = e.data.css || '';
                    }

                    if (e.data.action === 'tokoku_set_theme') {
                        var isDark = (e.data.theme === 'dark');
                        document.documentElement.classList.toggle('theme-dark', isDark);
                        document.documentElement.classList.toggle('theme-light', !isDark);
                        document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
                        if (document.body) {
                            document.body.classList.toggle('theme-dark', isDark);
                            document.body.classList.toggle('theme-light', !isDark);
                        }
                    }
                });

                // Pertahankan parameter tokoku_preview=1 pada seluruh navigasi link internal
                document.addEventListener('click', function(e) {
                    var anchor = e.target.closest('a');
                    if (!anchor || !anchor.href) return;
                    
                    var href = anchor.getAttribute('href');
                    if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('tel:') || href.startsWith('mailto:') || href.startsWith('https://wa.me')) {
                        return;
                    }

                    try {
                        var targetUrl = new URL(anchor.href, window.location.origin);
                        if (targetUrl.origin === window.location.origin) {
                            targetUrl.searchParams.set('tokoku_preview', '1');
                            anchor.href = targetUrl.toString();
                        }
                    } catch(err) {}
                });

                // Beritahu parent studio setelah DOM siap
                window.addEventListener('DOMContentLoaded', function() {
                    try {
                        window.parent.postMessage({
                            action: 'tokoku_preview_loaded',
                            url: window.location.href,
                            title: document.title
                        }, '*');
                    } catch(err) {}
                });
            })();
        </script>
        <?php
    endif;
}, 999 );

/**
 * Auto-install & auto-activate bundled plugins (TokoKu Bulk Product Editor)
 * Otomatis menginstal dan mengaktifkan plugin saat tema diperbarui atau diaktifkan.
 */
function tokoku_auto_install_bundled_plugins() {
    if ( ! is_admin() ) {
        return;
    }

    $bundled_dir = get_template_directory() . '/tokoku-bulk-editor';
    if ( ! is_dir( $bundled_dir ) || ! defined( 'WP_PLUGIN_DIR' ) ) {
        return;
    }

    $target_version    = '2.0.0';
    $installed_plugin  = WP_PLUGIN_DIR . '/tokoku-bulk-editor/tokoku-bulk-editor.php';
    $installed_version = get_option( 'tokoku_bulk_editor_installed_ver', '0.0.0' );

    // Periksa apakah plugin belum terpasang atau versinya lebih lama dari bundle tema
    if ( ! file_exists( $installed_plugin ) || version_compare( $installed_version, $target_version, '<' ) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        WP_Filesystem();
        global $wp_filesystem;

        $plugin_dest = trailingslashit( WP_PLUGIN_DIR ) . 'tokoku-bulk-editor';
        if ( ! is_dir( $plugin_dest ) ) {
            wp_mkdir_p( $plugin_dest );
        }

        // Salin file plugin dari bundle tema ke direktori plugins WordPress
        if ( function_exists( 'copy_dir' ) ) {
            copy_dir( $bundled_dir, $plugin_dest );
        }

        // Otomatis aktifkan plugin jika belum aktif
        if ( ! function_exists( 'activate_plugin' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugin_rel_path = 'tokoku-bulk-editor/tokoku-bulk-editor.php';
        update_option( 'tokoku_bulk_editor_installed_ver', $target_version, true );

        if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin_rel_path ) && ! is_plugin_active( $plugin_rel_path ) ) {
            if ( defined( 'TOKOKU_BULK_EDITOR_VERSION' ) ) {
                // Jika sudah dimuat oleh tema pada request ini, daftarkan ke active_plugins tanpa re-include file
                $active_plugins = (array) get_option( 'active_plugins', array() );
                if ( ! in_array( $plugin_rel_path, $active_plugins, true ) ) {
                    $active_plugins[] = $plugin_rel_path;
                    sort( $active_plugins );
                    update_option( 'active_plugins', $active_plugins );
                }
            } else {
                activate_plugin( $plugin_rel_path, '', false, true );
            }
        }
    }
}
add_action( 'admin_init', 'tokoku_auto_install_bundled_plugins' );
add_action( 'after_switch_theme', 'tokoku_auto_install_bundled_plugins' );



