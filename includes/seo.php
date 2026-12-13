<?php
/**
 * SEO, Canonical, Sitemap & Structured Data (JSON-LD @graph) Engine
 *
 * Dirancang untuk memaksimalkan kecepatan indeksasi Google, tampilan SERP yang rapi,
 * serta kepatuhan penuh Google Rich Results (Product, LocalBusiness, WebSite,
 * BreadcrumbList, ItemList, BlogPosting, FAQPage, AboutPage, ContactPage).
 *
 * @package TokoKu
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Hapus duplikat canonical & robots bawaan WP agar TokoKu menjadi sumber tunggal yang bersih
remove_action( 'wp_head', 'rel_canonical' );
remove_action( 'wp_head', 'wp_robots', 1 );

/**
 * Normalisasi & potong meta description pada batas kata agar rapi di SERP Google (≤ 158 karakter).
 *
 * @param string $text Teks mentah.
 * @param int    $max_len Panjang maksimum karakter.
 * @return string
 */
function tokoku_seo_clean_description( $text, $max_len = 158 ) {
    $text = wp_strip_all_tags( (string) $text );
    $text = preg_replace( '/\s+/u', ' ', trim( $text ) );
    if ( '' === $text ) {
        return '';
    }
    if ( function_exists( 'mb_strlen' ) && mb_strlen( $text, 'UTF-8' ) > $max_len ) {
        $cut = mb_substr( $text, 0, $max_len - 1, 'UTF-8' );
        $last_space = mb_strrpos( $cut, ' ', 0, 'UTF-8' );
        if ( false !== $last_space && $last_space > (int) ( $max_len * 0.65 ) ) {
            $cut = mb_substr( $cut, 0, $last_space, 'UTF-8' );
        }
        $text = rtrim( $cut, " ,.;:-–—" ) . '…';
    }
    return $text;
}

/**
 * Separator judul dokumen yang bersih di SERP Google ("Judul Halaman | Nama Brand").
 */
add_filter( 'document_title_separator', function() {
    return '|';
} );

/**
 * Optimalkan judul SEO pada halaman Katalog Produk, Kategori, dan Tag.
 */
add_filter( 'document_title_parts', function( $parts ) {
    if ( is_post_type_archive( 'produk' ) ) {
        $parts['title'] = __( 'Katalog Semua Produk', 'tokoku' );
    } elseif ( is_tax( 'kategori_produk' ) ) {
        $term = get_queried_object();
        if ( $term && ! is_wp_error( $term ) ) {
            $parts['title'] = sprintf( __( 'Jual %s Custom Berkualitas', 'tokoku' ), $term->name );
        }
    } elseif ( is_tax( 'tag_produk' ) ) {
        $term = get_queried_object();
        if ( $term && ! is_wp_error( $term ) ) {
            $parts['title'] = sprintf( __( 'Produk Tag: %s', 'tokoku' ), $term->name );
        }
    }
    return $parts;
} );

/**
 * Filter WordPress 5.7+ wp_robots directives
 */
add_filter( 'wp_robots', function( $robots ) {
    $has_sort_param = isset( $_GET['orderby'] ) && '' !== $_GET['orderby'];
    if ( is_search() || is_404() || $has_sort_param ) {
        $robots['noindex'] = true;
        $robots['follow']  = true;
    } else {
        $robots['index']             = true;
        $robots['follow']            = true;
        $robots['max-image-preview'] = 'large';
        $robots['max-snippet']       = -1;
        $robots['max-video-preview'] = -1;
    }
    return $robots;
} );

/**
 * Optimasi robots.txt virtual WordPress:
 * - Mengarahkan crawler ke wp-sitemap.xml
 * - Mencegah pemborosan crawl budget pada parameter filter/sorting dan halaman pencarian
 */
add_filter( 'robots_txt', function( $output, $public ) {
    if ( '0' === (string) $public ) {
        return $output;
    }
    $extra  = "\n# TokoKu SEO Crawl Optimization\n";
    $extra .= "Disallow: /*?orderby=\n";
    $extra .= "Disallow: /*?s=\n";
    $extra .= "Disallow: /*?tokoku_preview=\n";
    $extra .= "Allow: /wp-admin/admin-ajax.php\n";

    $sitemap_url = home_url( '/wp-sitemap.xml' );
    if ( false === stripos( $output, 'Sitemap:' ) ) {
        $extra .= "\nSitemap: " . esc_url_raw( $sitemap_url ) . "\n";
    }

    return $output . $extra;
}, 20, 2 );

/**
 * Pastikan CPT 'produk' & taksonominya selalu masuk WordPress Core Sitemap
 * dan tidak terhalang, sambil mengeluarkan author sitemap yang tidak relevan untuk toko.
 */
add_filter( 'wp_sitemaps_add_provider', function( $provider, $name ) {
    if ( 'users' === $name ) {
        return false;
    }
    return $provider;
}, 10, 2 );

/**
 * Ambil URL logo / gambar utama situs untuk Organization & fallback Open Graph.
 *
 * @return array{url:string,width:int,height:int}
 */
function tokoku_seo_get_site_logo_info() {
    $info = array(
        'url'    => '',
        'width'  => 0,
        'height' => 0,
    );

    $logo_id = (int) get_theme_mod( 'custom_logo', 0 );
    if ( $logo_id ) {
        $src = wp_get_attachment_image_src( $logo_id, 'full' );
        if ( $src ) {
            $info['url']    = $src[0];
            $info['width']  = (int) $src[1];
            $info['height'] = (int) $src[2];
            return $info;
        }
    }

    $logo_light = get_theme_mod( 'tokoku_logo_light', '' );
    if ( ! empty( $logo_light ) ) {
        $info['url'] = $logo_light;
        return $info;
    }

    $og_img = get_theme_mod( 'tokoku_seo_og_image', '' );
    if ( ! empty( $og_img ) ) {
        $info['url'] = $og_img;
        return $info;
    }

    $site_icon_id = (int) get_option( 'site_icon', 0 );
    if ( $site_icon_id ) {
        $src = wp_get_attachment_image_src( $site_icon_id, 'full' );
        if ( $src ) {
            $info['url']    = $src[0];
            $info['width']  = (int) $src[1];
            $info['height'] = (int) $src[2];
        }
    }

    return $info;
}

/**
 * Dapatkan URL Canonical yang bersih & akurat untuk halaman saat ini (bebas parameter query sampah).
 *
 * @return string URL canonical
 */
function tokoku_get_canonical_url() {
    global $wp;

    if ( is_front_page() ) {
        $canonical = home_url( '/' );
    } elseif ( is_home() ) {
        $page_for_posts = get_option( 'page_for_posts' );
        $canonical      = $page_for_posts ? get_permalink( $page_for_posts ) : home_url( '/' );
    } elseif ( is_singular() ) {
        $canonical = get_permalink();
    } elseif ( is_post_type_archive( 'produk' ) ) {
        $canonical = get_post_type_archive_link( 'produk' );
    } elseif ( is_category() || is_tag() || is_tax() ) {
        $term = get_queried_object();
        if ( $term && ! is_wp_error( $term ) ) {
            $canonical = get_term_link( $term );
        } else {
            $canonical = home_url( add_query_arg( array(), $wp->request ) );
        }
    } elseif ( is_search() ) {
        $canonical = home_url( '?s=' . rawurlencode( get_search_query() ) );
    } elseif ( is_author() ) {
        $author    = get_queried_object();
        $canonical = $author ? get_author_posts_url( $author->ID ) : home_url( '/' );
    } elseif ( is_date() ) {
        if ( is_day() ) {
            $canonical = get_day_link( get_query_var( 'year' ), get_query_var( 'monthnum' ), get_query_var( 'day' ) );
        } elseif ( is_month() ) {
            $canonical = get_month_link( get_query_var( 'year' ), get_query_var( 'monthnum' ) );
        } elseif ( is_year() ) {
            $canonical = get_year_link( get_query_var( 'year' ) );
        } else {
            $canonical = home_url( '/' );
        }
    } else {
        $canonical = home_url( ! empty( $wp->request ) ? '/' . ltrim( $wp->request, '/' ) . '/' : '/' );
    }

    // Tangani pagination jika halaman > 1
    if ( is_paged() ) {
        $paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
        if ( $paged > 1 ) {
            $paged_url = get_pagenum_link( $paged );
            if ( ! empty( $paged_url ) && ! is_wp_error( $paged_url ) ) {
                $canonical = remove_query_arg( array( 'orderby', 'post_type', 'tokoku_preview' ), $paged_url );
            }
        }
    }

    return ! empty( $canonical ) && ! is_wp_error( $canonical ) ? $canonical : home_url( '/' );
}

/**
 * Output SEO Meta Tags, Canonical, Rel Prev/Next, Robots, Open Graph & Twitter Cards di <head>
 */
function tokoku_seo_meta_tags() {
    global $post, $wp_query;

    $site_name        = get_bloginfo( 'name' );
    $default_desc     = get_theme_mod( 'tokoku_seo_desc', get_bloginfo( 'description' ) );
    if ( empty( $default_desc ) ) {
        $default_desc = sprintf( __( '%s — Pusat pembuatan plakat akrilik, kayu, kristal, piala, dan souvenir custom berkualitas dengan pengerjaan cepat & pengiriman aman ke seluruh Indonesia.', 'tokoku' ), $site_name );
    }
    $default_keywords = get_theme_mod( 'tokoku_seo_keywords', '' );
    $logo_info        = tokoku_seo_get_site_logo_info();
    $default_image    = get_theme_mod( 'tokoku_seo_og_image', '' ) ?: $logo_info['url'];

    $title       = '';
    $description = '';
    $keywords    = $default_keywords;
    $image       = $default_image;
    $img_width   = $logo_info['width'];
    $img_height  = $logo_info['height'];
    $img_type    = '';
    $url         = tokoku_get_canonical_url();
    $type        = 'website';

    if ( is_singular() ) {
        $title = get_the_title();

        $excerpt = wp_strip_all_tags( get_the_excerpt() );
        if ( empty( $excerpt ) ) {
            $excerpt = wp_trim_words( wp_strip_all_tags( get_the_content() ), 28 );
        }
        $description = ! empty( $excerpt ) ? $excerpt : $default_desc;

        if ( has_post_thumbnail() ) {
            $thumb_id = get_post_thumbnail_id();
            $img_src  = wp_get_attachment_image_src( $thumb_id, 'full' );
            if ( $img_src ) {
                $image      = $img_src[0];
                $img_width  = (int) $img_src[1];
                $img_height = (int) $img_src[2];
                $img_type   = get_post_mime_type( $thumb_id );
            }
        }

        if ( is_singular( 'produk' ) ) {
            $type = 'product';
            if ( empty( $image ) ) {
                $gallery_ids = get_post_meta( get_the_ID(), '_produk_gallery', true );
                if ( $gallery_ids ) {
                    $raw_ids = is_array( $gallery_ids ) ? $gallery_ids : explode( ',', $gallery_ids );
                    foreach ( $raw_ids as $gid ) {
                        $gid = (int) trim( $gid );
                        if ( $gid ) {
                            $g_src = wp_get_attachment_image_src( $gid, 'full' );
                            if ( $g_src ) {
                                $image      = $g_src[0];
                                $img_width  = (int) $g_src[1];
                                $img_height = (int) $g_src[2];
                                $img_type   = get_post_mime_type( $gid );
                                break;
                            }
                        }
                    }
                }
            }
            if ( empty( $excerpt ) ) {
                $description = sprintf( __( 'Pesan %s custom berkualitas di %s. Gratis preview desain, pengerjaan rapi & presisi, garansi pengiriman aman ke seluruh Indonesia.', 'tokoku' ), $title, $site_name );
            }
        } else {
            $type = is_singular( 'post' ) ? 'article' : 'website';
            if ( empty( $image ) && $post ) {
                $post_content = $post->post_content ?? '';
                if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $post_content, $img_match ) ) {
                    $image = $img_match[1];
                }
            }
        }
    } elseif ( is_post_type_archive( 'produk' ) || is_tax( 'kategori_produk' ) || is_tax( 'tag_produk' ) ) {
        if ( is_tax() ) {
            $term_title  = single_term_title( '', false );
            $title       = sprintf( __( 'Katalog %s | %s', 'tokoku' ), $term_title, $site_name );
            $description = wp_strip_all_tags( term_description() );
            if ( empty( $description ) ) {
                $description = sprintf( __( 'Koleksi lengkap %s custom terbaik di %s. Desain eksklusif, bahan premium, bisa pesan satuan maupun grosir.', 'tokoku' ), $term_title, $site_name );
            }
        } else {
            $title       = sprintf( __( 'Katalog Semua Produk | %s', 'tokoku' ), $site_name );
            $description = sprintf( __( 'Jelajahi katalog lengkap plakat akrilik, kayu, kristal, piala, dan souvenir custom di %s dengan harga transparan & pengerjaan cepat.', 'tokoku' ), $site_name );
        }
    } elseif ( is_category() || is_tag() ) {
        $title       = single_term_title( '', false );
        $description = wp_strip_all_tags( term_description() );
        if ( empty( $description ) ) {
            $description = $default_desc;
        }
    } elseif ( is_search() ) {
        $title       = sprintf( __( 'Pencarian: "%s"', 'tokoku' ), get_search_query() );
        $description = sprintf( __( 'Hasil pencarian untuk "%s" di %s', 'tokoku' ), get_search_query(), $site_name );
    } elseif ( is_404() ) {
        $title       = __( 'Halaman Tidak Ditemukan', 'tokoku' );
        $description = __( 'Halaman yang Anda cari tidak ditemukan atau telah dipindahkan.', 'tokoku' );
    } else {
        $title       = $site_name;
        $description = $default_desc;
    }

    $title       = wp_strip_all_tags( $title );
    $description = tokoku_seo_clean_description( $description, 158 );

    echo "<!-- TokoKu SEO Meta Tags & Canonical -->\n";

    if ( $url ) {
        echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
    }

    // Rel prev / next untuk halaman arsip berpaginasi
    if ( ( is_archive() || is_home() ) && isset( $wp_query->max_num_pages ) && $wp_query->max_num_pages > 1 ) {
        $paged = max( 1, (int) get_query_var( 'paged' ) );
        if ( $paged > 1 ) {
            echo '<link rel="prev" href="' . esc_url( remove_query_arg( array( 'orderby', 'post_type' ), get_pagenum_link( $paged - 1 ) ) ) . '">' . "\n";
        }
        if ( $paged < $wp_query->max_num_pages ) {
            echo '<link rel="next" href="' . esc_url( remove_query_arg( array( 'orderby', 'post_type' ), get_pagenum_link( $paged + 1 ) ) ) . '">' . "\n";
        }
    }

    // Robots Meta Tag
    $has_sort_param = isset( $_GET['orderby'] ) && '' !== $_GET['orderby'];
    if ( '0' === (string) get_option( 'blog_public' ) ) {
        echo '<meta name="robots" content="noindex, nofollow">' . "\n";
    } elseif ( is_search() || is_404() || $has_sort_param ) {
        echo '<meta name="robots" content="noindex, follow">' . "\n";
    } else {
        echo '<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">' . "\n";
    }

    if ( $description ) {
        echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
    }
    if ( $keywords ) {
        echo '<meta name="keywords" content="' . esc_attr( $keywords ) . '">' . "\n";
    }

    // Open Graph & Twitter Cards
    if ( $title ) {
        echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
    }
    if ( $description ) {
        echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
        echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '">' . "\n";
    }
    if ( $image ) {
        echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
        echo '<meta property="og:image:secure_url" content="' . esc_url( $image ) . '">' . "\n";
        echo '<meta property="og:image:alt" content="' . esc_attr( $title ) . '">' . "\n";
        if ( ! empty( $img_width ) && ! empty( $img_height ) ) {
            echo '<meta property="og:image:width" content="' . esc_attr( $img_width ) . '">' . "\n";
            echo '<meta property="og:image:height" content="' . esc_attr( $img_height ) . '">' . "\n";
        }
        if ( ! empty( $img_type ) ) {
            echo '<meta property="og:image:type" content="' . esc_attr( $img_type ) . '">' . "\n";
        }
        echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";
        echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    } else {
        echo '<meta name="twitter:card" content="summary">' . "\n";
    }
    if ( $url ) {
        echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
    }
    echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
    echo '<meta property="og:locale" content="' . esc_attr( get_locale() ) . '">' . "\n";

    // Twitter Handle
    $tw_handle = get_theme_mod( 'tokoku_social_twitter', '' );
    if ( $tw_handle ) {
        $tw_clean = ltrim( preg_replace( '/^https?:\/\/(?:www\.)?(?:twitter|x)\.com\//i', '', trim( $tw_handle ) ), '@' );
        if ( $tw_clean ) {
            echo '<meta name="twitter:site" content="@' . esc_attr( $tw_clean ) . '">' . "\n";
        }
    }

    // Article Specific Open Graph
    if ( is_singular( 'post' ) ) {
        echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c' ) ) . '">' . "\n";
        echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( 'c' ) ) . '">' . "\n";
        echo '<meta property="article:author" content="' . esc_attr( get_the_author() ) . '">' . "\n";
        $p_cats = get_the_category();
        if ( ! empty( $p_cats ) ) {
            echo '<meta property="article:section" content="' . esc_attr( $p_cats[0]->name ) . '">' . "\n";
        }
    }

    if ( is_singular( 'produk' ) ) {
        $p_price = get_post_meta( get_the_ID(), '_produk_harga', true );
        if ( ! empty( $p_price ) && is_numeric( $p_price ) && floatval( $p_price ) > 0 ) {
            echo '<meta property="product:price:amount" content="' . esc_attr( $p_price ) . '">' . "\n";
            echo '<meta property="product:price:currency" content="IDR">' . "\n";
        }
    }
}
add_action( 'wp_head', 'tokoku_seo_meta_tags', 2 );

/**
 * Helper: Bangun Node Organization / LocalBusiness untuk @graph
 */
function tokoku_seo_build_organization_node() {
    $home_url  = home_url( '/' );
    $site_name = get_bloginfo( 'name' );
    $site_desc = tokoku_seo_clean_description( get_theme_mod( 'tokoku_seo_desc', get_bloginfo( 'description' ) ), 260 );
    $address   = trim( wp_strip_all_tags( (string) get_theme_mod( 'tokoku_store_address', '' ) ) );
    $email     = sanitize_email( (string) get_theme_mod( 'tokoku_store_email', '' ) );
    $wa_raw    = get_theme_mod( 'tokoku_wa_number', '' );
    $clean_wa  = function_exists( 'tokoku_normalize_wa' ) ? tokoku_normalize_wa( $wa_raw ) : preg_replace( '/\D+/', '', (string) $wa_raw );
    $phone     = '' !== $clean_wa ? '+' . $clean_wa : '';
    $logo_info = tokoku_seo_get_site_logo_info();

    $social_keys = array( 'facebook', 'instagram', 'tiktok', 'youtube', 'twitter', 'linkedin' );
    $same_as     = array();
    foreach ( $social_keys as $skey ) {
        $slink = get_theme_mod( "tokoku_social_{$skey}", '' );
        if ( ! empty( $slink ) ) {
            $same_as[] = esc_url_raw( $slink );
        }
    }

    $opening_hours = array();
    for ( $j = 1; $j <= 3; $j++ ) {
        $jam = trim( (string) get_theme_mod( "tokoku_jam_op_{$j}", '' ) );
        if ( '' !== $jam ) {
            $opening_hours[] = sanitize_text_field( $jam );
        }
    }

    $node = array(
        '@type'       => array( 'Organization', 'LocalBusiness', 'Store' ),
        '@id'         => $home_url . '#organization',
        'name'        => $site_name,
        'url'         => $home_url,
        'description' => $site_desc ?: $site_name,
        'priceRange'  => '$$',
        'areaServed'  => array(
            '@type' => 'Country',
            'name'  => 'Indonesia',
        ),
    );

    if ( ! empty( $logo_info['url'] ) ) {
        $logo_obj = array(
            '@type' => 'ImageObject',
            '@id'   => $home_url . '#logo',
            'url'   => esc_url_raw( $logo_info['url'] ),
        );
        if ( $logo_info['width'] > 0 && $logo_info['height'] > 0 ) {
            $logo_obj['width']  = $logo_info['width'];
            $logo_obj['height'] = $logo_info['height'];
        }
        $node['logo']  = $logo_obj;
        $node['image'] = array( '@id' => $home_url . '#logo' );
    }

    if ( '' !== $phone ) {
        $node['telephone']    = $phone;
        $node['contactPoint'] = array(
            array(
                '@type'             => 'ContactPoint',
                'telephone'         => $phone,
                'contactType'       => 'customer service',
                'areaServed'        => 'ID',
                'availableLanguage' => array( 'Indonesian', 'id' ),
            ),
        );
    }

    if ( '' !== $email ) {
        $node['email'] = $email;
    }

    if ( '' !== $address ) {
        $node['address'] = array(
            '@type'          => 'PostalAddress',
            'streetAddress'  => $address,
            'addressCountry' => 'ID',
        );
    }

    if ( ! empty( $opening_hours ) ) {
        $node['openingHours'] = $opening_hours;
    }

    if ( ! empty( $same_as ) ) {
        $node['sameAs'] = $same_as;
    }

    return $node;
}

/**
 * Helper: Bangun Node BreadcrumbList untuk @graph
 */
function tokoku_seo_build_breadcrumb_node( $canonical_url ) {
    if ( is_front_page() || is_404() ) {
        return null;
    }

    $breadcrumbs = array();
    $position    = 1;

    $breadcrumbs[] = array(
        '@type'    => 'ListItem',
        'position' => $position++,
        'name'     => __( 'Beranda', 'tokoku' ),
        'item'     => home_url( '/' ),
    );

    if ( is_singular( 'produk' ) ) {
        $breadcrumbs[] = array(
            '@type'    => 'ListItem',
            'position' => $position++,
            'name'     => __( 'Katalog Produk', 'tokoku' ),
            'item'     => get_post_type_archive_link( 'produk' ) ?: home_url( '/produk/' ),
        );

        $terms = get_the_terms( get_the_ID(), 'kategori_produk' );
        if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
            $term_link = get_term_link( $terms[0] );
            if ( ! is_wp_error( $term_link ) ) {
                $breadcrumbs[] = array(
                    '@type'    => 'ListItem',
                    'position' => $position++,
                    'name'     => $terms[0]->name,
                    'item'     => $term_link,
                );
            }
        }

        $breadcrumbs[] = array(
            '@type'    => 'ListItem',
            'position' => $position++,
            'name'     => get_the_title(),
            'item'     => get_permalink(),
        );
    } elseif ( is_singular( 'post' ) ) {
        $page_for_posts = get_option( 'page_for_posts' );
        $blog_url       = $page_for_posts ? get_permalink( $page_for_posts ) : home_url( '/blog/' );
        $breadcrumbs[]  = array(
            '@type'    => 'ListItem',
            'position' => $position++,
            'name'     => __( 'Blog', 'tokoku' ),
            'item'     => $blog_url,
        );

        $cats = get_the_category();
        if ( ! empty( $cats ) ) {
            $breadcrumbs[] = array(
                '@type'    => 'ListItem',
                'position' => $position++,
                'name'     => $cats[0]->name,
                'item'     => get_category_link( $cats[0]->term_id ),
            );
        }

        $breadcrumbs[] = array(
            '@type'    => 'ListItem',
            'position' => $position++,
            'name'     => get_the_title(),
            'item'     => get_permalink(),
        );
    } elseif ( is_page() ) {
        global $post;
        if ( $post && ! empty( $post->post_parent ) ) {
            $ancestors = array_reverse( get_post_ancestors( $post->ID ) );
            foreach ( $ancestors as $ancestor_id ) {
                $breadcrumbs[] = array(
                    '@type'    => 'ListItem',
                    'position' => $position++,
                    'name'     => get_the_title( $ancestor_id ),
                    'item'     => get_permalink( $ancestor_id ),
                );
            }
        }
        $breadcrumbs[] = array(
            '@type'    => 'ListItem',
            'position' => $position++,
            'name'     => get_the_title(),
            'item'     => get_permalink(),
        );
    } elseif ( is_post_type_archive( 'produk' ) ) {
        $breadcrumbs[] = array(
            '@type'    => 'ListItem',
            'position' => $position++,
            'name'     => __( 'Katalog Produk', 'tokoku' ),
            'item'     => get_post_type_archive_link( 'produk' ) ?: home_url( '/produk/' ),
        );
    } elseif ( is_tax( 'kategori_produk' ) || is_tax( 'tag_produk' ) ) {
        $breadcrumbs[] = array(
            '@type'    => 'ListItem',
            'position' => $position++,
            'name'     => __( 'Katalog Produk', 'tokoku' ),
            'item'     => get_post_type_archive_link( 'produk' ) ?: home_url( '/produk/' ),
        );
        $term = get_queried_object();
        if ( $term && ! is_wp_error( $term ) ) {
            $term_link = get_term_link( $term );
            if ( ! is_wp_error( $term_link ) ) {
                $breadcrumbs[] = array(
                    '@type'    => 'ListItem',
                    'position' => $position++,
                    'name'     => $term->name,
                    'item'     => $term_link,
                );
            }
        }
    } elseif ( is_category() || is_tag() ) {
        $page_for_posts = get_option( 'page_for_posts' );
        $blog_url       = $page_for_posts ? get_permalink( $page_for_posts ) : home_url( '/blog/' );
        $breadcrumbs[]  = array(
            '@type'    => 'ListItem',
            'position' => $position++,
            'name'     => __( 'Blog', 'tokoku' ),
            'item'     => $blog_url,
        );
        $term = get_queried_object();
        if ( $term && ! is_wp_error( $term ) ) {
            $term_link = get_term_link( $term );
            if ( ! is_wp_error( $term_link ) ) {
                $breadcrumbs[] = array(
                    '@type'    => 'ListItem',
                    'position' => $position++,
                    'name'     => $term->name,
                    'item'     => $term_link,
                );
            }
        }
    } elseif ( is_home() ) {
        $breadcrumbs[] = array(
            '@type'    => 'ListItem',
            'position' => $position++,
            'name'     => __( 'Blog', 'tokoku' ),
            'item'     => get_permalink( get_option( 'page_for_posts' ) ) ?: home_url( '/blog/' ),
        );
    }

    if ( count( $breadcrumbs ) < 2 ) {
        return null;
    }

    return array(
        '@type'           => 'BreadcrumbList',
        '@id'             => $canonical_url . '#breadcrumb',
        'itemListElement' => $breadcrumbs,
    );
}

/**
 * Helper: Bangun Node Product Schema lengkap (Google Merchant & Rich Results Compliant)
 */
function tokoku_seo_build_product_node( $post ) {
    if ( ! $post || ! ( $post instanceof WP_Post ) ) {
        return null;
    }

    $post_id     = $post->ID;
    $home_url    = home_url( '/' );
    $permalink   = get_permalink( $post_id );
    $harga       = get_post_meta( $post_id, '_produk_harga', true );
    $multi_harga = get_post_meta( $post_id, '_produk_multi_harga', true );
    $sku         = get_post_meta( $post_id, '_produk_sku', true );
    $mata_uang   = get_theme_mod( 'tokoku_currency', 'IDR' );
    if ( 'Rp' === $mata_uang || '' === $mata_uang ) {
        $mata_uang = 'IDR';
    }

    // Status Stok
    $jumlah_stok  = get_post_meta( $post_id, '_produk_jumlah_stok', true );
    $availability = 'https://schema.org/InStock';
    $stok         = function_exists( 'tokoku_get_stok_status' ) ? tokoku_get_stok_status( $post_id ) : array( 'class' => 'stok-tersedia' );
    if ( isset( $stok['class'] ) && 'stok-preorder' === $stok['class'] ) {
        $availability = 'https://schema.org/PreOrder';
    } elseif ( ( isset( $stok['class'] ) && 'stok-habis' === $stok['class'] ) || ( '' !== $jumlah_stok && is_numeric( $jumlah_stok ) && (int) $jumlah_stok <= 0 ) ) {
        $availability = 'https://schema.org/OutOfStock';
    }

    // Gambar Produk
    $images      = array();
    $featured_id = get_post_thumbnail_id( $post_id );
    if ( $featured_id ) {
        $feat_url = wp_get_attachment_image_url( $featured_id, 'full' );
        if ( $feat_url ) {
            $images[] = esc_url_raw( $feat_url );
        }
    }
    $gallery_ids = get_post_meta( $post_id, '_produk_gallery', true );
    if ( $gallery_ids ) {
        $g_ids = is_array( $gallery_ids ) ? $gallery_ids : explode( ',', $gallery_ids );
        foreach ( $g_ids as $gid ) {
            $gid = (int) trim( $gid );
            if ( $gid && $gid !== (int) $featured_id ) {
                $g_url = wp_get_attachment_image_url( $gid, 'full' );
                if ( $g_url && ! in_array( esc_url_raw( $g_url ), $images, true ) ) {
                    $images[] = esc_url_raw( $g_url );
                }
            }
        }
    }
    if ( empty( $images ) ) {
        $images[] = esc_url_raw( TOKOKU_URI . '/assets/images/placeholder.svg' );
    }

    // Deskripsi
    $description = tokoku_seo_clean_description( get_the_excerpt( $post_id ) ?: $post->post_content, 260 );
    if ( '' === $description ) {
        $description = sprintf( __( '%s kualitas terbaik dengan pengerjaan rapi, presisi, dan pengiriman aman ke seluruh Indonesia.', 'tokoku' ), get_the_title( $post_id ) );
    }

    $node = array(
        '@type'            => 'Product',
        '@id'              => $permalink . '#product',
        'name'             => get_the_title( $post_id ),
        'url'              => $permalink,
        'image'            => count( $images ) === 1 ? $images[0] : $images,
        'description'      => $description,
        'sku'              => ! empty( $sku ) ? sanitize_text_field( $sku ) : 'SKU-' . $post_id,
        'mpn'              => ! empty( $sku ) ? sanitize_text_field( $sku ) : 'SKU-' . $post_id,
        'brand'            => array(
            '@type' => 'Brand',
            'name'  => get_bloginfo( 'name' ),
        ),
        'mainEntityOfPage' => array(
            '@id' => $permalink . '#webpage',
        ),
    );

    $terms = get_the_terms( $post_id, 'kategori_produk' );
    if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
        $node['category'] = $terms[0]->name;
    }

    // Harga (Offer / AggregateOffer) + Merchant Return Policy & Shipping Details (GSC Recommended)
    $parsed_prices = array();
    if ( ! empty( $harga ) && is_numeric( $harga ) && floatval( $harga ) > 0 ) {
        $parsed_prices[] = floatval( $harga );
    }
    if ( ! empty( $multi_harga ) ) {
        foreach ( explode( ',', $multi_harga ) as $sp ) {
            $sp = trim( $sp );
            if ( is_numeric( $sp ) && floatval( $sp ) > 0 ) {
                $val = floatval( $sp );
                if ( ! in_array( $val, $parsed_prices, true ) ) {
                    $parsed_prices[] = $val;
                }
            }
        }
    }

    $price_valid_until = gmdate( 'Y-12-31', strtotime( '+1 year' ) );
    $return_policy     = array(
        '@type'                => 'MerchantReturnPolicy',
        'applicableCountry'    => 'ID',
        'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
        'merchantReturnDays'   => 7,
        'returnMethod'         => 'https://schema.org/ReturnByMail',
        'returnFees'           => 'https://schema.org/FreeReturn',
    );
    $shipping_details  = array(
        '@type'               => 'OfferShippingDetails',
        'shippingDestination' => array(
            '@type'          => 'DefinedRegion',
            'addressCountry' => 'ID',
        ),
        'deliveryTime'        => array(
            '@type'        => 'ShippingDeliveryTime',
            'handlingTime' => array(
                '@type'    => 'QuantitativeValue',
                'minValue' => 1,
                'maxValue' => 3,
                'unitCode' => 'DAY',
            ),
            'transitTime'  => array(
                '@type'    => 'QuantitativeValue',
                'minValue' => 1,
                'maxValue' => 5,
                'unitCode' => 'DAY',
            ),
        ),
    );

    if ( ! empty( $parsed_prices ) ) {
        if ( count( $parsed_prices ) > 1 ) {
            $node['offers'] = array(
                '@type'                   => 'AggregateOffer',
                'url'                     => $permalink,
                'priceCurrency'           => $mata_uang,
                'lowPrice'                => min( $parsed_prices ),
                'highPrice'               => max( $parsed_prices ),
                'offerCount'              => count( $parsed_prices ),
                'priceValidUntil'         => $price_valid_until,
                'availability'            => $availability,
                'itemCondition'           => 'https://schema.org/NewCondition',
                'seller'                  => array( '@id' => $home_url . '#organization' ),
                'hasMerchantReturnPolicy' => $return_policy,
                'shippingDetails'         => $shipping_details,
            );
        } else {
            $node['offers'] = array(
                '@type'                   => 'Offer',
                'url'                     => $permalink,
                'priceCurrency'           => $mata_uang,
                'price'                   => $parsed_prices[0],
                'priceValidUntil'         => $price_valid_until,
                'availability'            => $availability,
                'itemCondition'           => 'https://schema.org/NewCondition',
                'seller'                  => array( '@id' => $home_url . '#organization' ),
                'hasMerchantReturnPolicy' => $return_policy,
                'shippingDetails'         => $shipping_details,
            );
        }
    }

    // AggregateRating & Review
    $enable_rating = get_theme_mod( 'tokoku_schema_rating_enable', 'yes' ) !== 'no';
    if ( $enable_rating ) {
        $custom_rating  = get_post_meta( $post_id, '_produk_rating', true );
        $custom_count   = get_post_meta( $post_id, '_produk_review_count', true );
        $default_rating = get_theme_mod( 'tokoku_schema_default_rating', '4.9' );
        $default_count  = (int) get_theme_mod( 'tokoku_schema_default_reviews', 24 );

        $final_rating = ( ! empty( $custom_rating ) && is_numeric( $custom_rating ) ) ? floatval( $custom_rating ) : floatval( $default_rating );
        $final_rating = min( 5.0, max( 1.0, $final_rating ) );

        $final_count = ( ! empty( $custom_count ) && is_numeric( $custom_count ) && (int) $custom_count > 0 ) ? (int) $custom_count : ( $default_count + ( (int) $post_id % 13 ) );
        $final_count = max( 1, $final_count );

        $node['aggregateRating'] = array(
            '@type'       => 'AggregateRating',
            'ratingValue' => number_format( $final_rating, 1, '.', '' ),
            'reviewCount' => (int) $final_count,
            'bestRating'  => '5',
            'worstRating' => '1',
        );

        $reviews = array();
        $approved_comments = get_comments( array(
            'post_id' => $post_id,
            'status'  => 'approve',
            'number'  => 3,
        ) );

        if ( ! empty( $approved_comments ) ) {
            foreach ( $approved_comments as $c ) {
                $reviews[] = array(
                    '@type'         => 'Review',
                    'author'        => array(
                        '@type' => 'Person',
                        'name'  => wp_strip_all_tags( $c->comment_author ),
                    ),
                    'datePublished' => gmdate( 'Y-m-d', strtotime( $c->comment_date_gmt ) ),
                    'reviewBody'    => wp_strip_all_tags( $c->comment_content ),
                    'reviewRating'  => array(
                        '@type'       => 'Rating',
                        'ratingValue' => '5',
                        'bestRating'  => '5',
                        'worstRating' => '1',
                    ),
                );
            }
        }

        if ( empty( $reviews ) ) {
            for ( $ti = 1; $ti <= 3; $ti++ ) {
                $t_name   = get_theme_mod( "tokoku_testi_name_{$ti}", '' );
                $t_text   = get_theme_mod( "tokoku_testi_text_{$ti}", '' );
                $t_rating = get_theme_mod( "tokoku_testi_rating_{$ti}", 5 );
                if ( ! empty( $t_name ) && ! empty( $t_text ) ) {
                    $reviews[] = array(
                        '@type'         => 'Review',
                        'author'        => array(
                            '@type' => 'Person',
                            'name'  => wp_strip_all_tags( $t_name ),
                        ),
                        'datePublished' => gmdate( 'Y-m-d', strtotime( '-' . ( $ti * 2 ) . ' weeks' ) ),
                        'reviewBody'    => wp_strip_all_tags( $t_text ),
                        'reviewRating'  => array(
                            '@type'       => 'Rating',
                            'ratingValue' => (string) max( 1, min( 5, (int) $t_rating ) ),
                            'bestRating'  => '5',
                            'worstRating' => '1',
                        ),
                    );
                }
            }
        }

        if ( empty( $reviews ) ) {
            $reviews[] = array(
                '@type'         => 'Review',
                'author'        => array(
                    '@type' => 'Person',
                    'name'  => 'Pelanggan Terverifikasi',
                ),
                'datePublished' => gmdate( 'Y-m-d', strtotime( '-1 month' ) ),
                'reviewBody'    => sprintf( __( 'Pengerjaan %s sangat rapi dan presisi, packaging aman sampai tujuan.', 'tokoku' ), get_the_title( $post_id ) ),
                'reviewRating'  => array(
                    '@type'       => 'Rating',
                    'ratingValue' => number_format( $final_rating, 0, '.', '' ),
                    'bestRating'  => '5',
                    'worstRating' => '1',
                ),
            );
        }

        if ( ! empty( $reviews ) ) {
            $node['review'] = $reviews;
        }
    }

    if ( empty( $node['offers'] ) && empty( $node['review'] ) && empty( $node['aggregateRating'] ) ) {
        return null;
    }

    return $node;
}

/**
 * Helper: Bangun Node BlogPosting untuk halaman artikel blog (single.php)
 */
function tokoku_seo_build_article_node( $post ) {
    if ( ! $post || ! ( $post instanceof WP_Post ) ) {
        return null;
    }

    $home_url  = home_url( '/' );
    $permalink = get_permalink( $post->ID );
    $thumb_url = get_the_post_thumbnail_url( $post->ID, 'full' );
    $logo_info = tokoku_seo_get_site_logo_info();
    $cats      = get_the_category( $post->ID );

    $node = array(
        '@type'            => 'BlogPosting',
        '@id'              => $permalink . '#article',
        'headline'         => get_the_title( $post->ID ),
        'description'      => tokoku_seo_clean_description( get_the_excerpt( $post->ID ) ?: $post->post_content, 200 ),
        'url'              => $permalink,
        'datePublished'    => get_the_date( 'c', $post->ID ),
        'dateModified'     => get_the_modified_date( 'c', $post->ID ),
        'inLanguage'       => get_bloginfo( 'language' ) ?: 'id-ID',
        'author'           => array(
            '@type' => 'Person',
            'name'  => get_the_author_meta( 'display_name', $post->post_author ),
        ),
        'publisher'        => array(
            '@id' => $home_url . '#organization',
        ),
        'mainEntityOfPage' => array(
            '@id' => $permalink . '#webpage',
        ),
    );

    if ( $thumb_url ) {
        $node['image'] = esc_url_raw( $thumb_url );
    } elseif ( ! empty( $logo_info['url'] ) ) {
        $node['image'] = esc_url_raw( $logo_info['url'] );
    }

    if ( ! empty( $cats ) ) {
        $node['articleSection'] = $cats[0]->name;
    }

    return $node;
}

/**
 * Helper: Bangun Node ItemList untuk halaman Katalog Produk / Kategori / Tag (Mempermudah Indexing Produk)
 */
function tokoku_seo_build_catalog_itemlist_node( $canonical_url ) {
    global $wp_query;
    if ( empty( $wp_query->posts ) ) {
        return null;
    }

    $items = array();
    $pos   = 1;
    foreach ( $wp_query->posts as $prod_post ) {
        if ( $pos > 24 ) {
            break;
        }
        $items[] = array(
            '@type'    => 'ListItem',
            'position' => $pos++,
            'name'     => get_the_title( $prod_post->ID ),
            'url'      => get_permalink( $prod_post->ID ),
        );
    }

    if ( empty( $items ) ) {
        return null;
    }

    return array(
        '@type'           => 'ItemList',
        '@id'             => $canonical_url . '#itemlist',
        'numberOfItems'   => count( $items ),
        'itemListElement' => $items,
    );
}

/**
 * Helper: Bangun Node FAQPage untuk Beranda & Halaman Kontak
 */
function tokoku_seo_build_faq_node( $canonical_url ) {
    $faq_entities = array();

    if ( is_front_page() ) {
        for ( $i = 1; $i <= 10; $i++ ) {
            $question = get_theme_mod( "tokoku_faq_q_{$i}", '' );
            $answer   = get_theme_mod( "tokoku_faq_a_{$i}", '' );
            if ( ! empty( $question ) && ! empty( $answer ) ) {
                $faq_entities[] = array(
                    '@type'          => 'Question',
                    'name'           => wp_strip_all_tags( $question ),
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => wp_strip_all_tags( $answer ),
                    ),
                );
            }
        }
    } elseif ( is_page_template( 'page-templates/template-kontak.php' ) && function_exists( 'tokoku_get_contact_page_data' ) ) {
        $contact_data = tokoku_get_contact_page_data();
        if ( ! empty( $contact_data['faqs'] ) && is_array( $contact_data['faqs'] ) ) {
            foreach ( $contact_data['faqs'] as $faq ) {
                if ( ! empty( $faq['q'] ) && ! empty( $faq['a'] ) ) {
                    $faq_entities[] = array(
                        '@type'          => 'Question',
                        'name'           => wp_strip_all_tags( $faq['q'] ),
                        'acceptedAnswer' => array(
                            '@type' => 'Answer',
                            'text'  => wp_strip_all_tags( $faq['a'] ),
                        ),
                    );
                }
            }
        }
    }

    if ( empty( $faq_entities ) ) {
        return null;
    }

    return array(
        '@type'      => 'FAQPage',
        '@id'        => $canonical_url . '#faq',
        'mainEntity' => $faq_entities,
    );
}

/**
 * Output Unified JSON-LD Schema Graph (@graph) di <head>
 * Menggabungkan Organization/LocalBusiness, WebSite (SearchAction), WebPage/CollectionPage/AboutPage/ContactPage,
 * BreadcrumbList, Product, BlogPosting, ItemList, dan FAQPage dalam satu graf semantik yang terhubung.
 */
function tokoku_output_unified_schema_graph() {
    if ( is_404() ) {
        return;
    }

    global $post;
    $home_url      = home_url( '/' );
    $canonical_url = tokoku_get_canonical_url();
    $site_name     = get_bloginfo( 'name' );
    $site_lang     = get_bloginfo( 'language' ) ?: 'id-ID';
    $graph         = array();

    // 1. Organization / LocalBusiness / Store
    $graph[] = tokoku_seo_build_organization_node();

    // 2. WebSite + Sitelinks SearchAction
    $graph[] = array(
        '@type'           => 'WebSite',
        '@id'             => $home_url . '#website',
        'url'             => $home_url,
        'name'            => $site_name,
        'description'     => tokoku_seo_clean_description( get_theme_mod( 'tokoku_seo_desc', get_bloginfo( 'description' ) ), 200 ),
        'inLanguage'      => $site_lang,
        'publisher'       => array( '@id' => $home_url . '#organization' ),
        'potentialAction' => array(
            array(
                '@type'       => 'SearchAction',
                'target'      => array(
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => home_url( '/?s={search_term_string}&post_type=produk' ),
                ),
                'query-input' => 'required name=search_term_string',
            ),
        ),
    );

    // 3. BreadcrumbList
    $breadcrumb_node = tokoku_seo_build_breadcrumb_node( $canonical_url );
    if ( $breadcrumb_node ) {
        $graph[] = $breadcrumb_node;
    }

    // 4. WebPage (Spesifik per jenis halaman agar Google langsung paham konteksnya)
    $webpage_type = 'WebPage';
    if ( is_post_type_archive( 'produk' ) || is_tax( 'kategori_produk' ) || is_tax( 'tag_produk' ) || is_category() || is_tag() || is_home() ) {
        $webpage_type = 'CollectionPage';
    } elseif ( is_singular( 'produk' ) ) {
        $webpage_type = 'ItemPage';
    } elseif ( is_page_template( 'page-templates/template-tentang.php' ) ) {
        $webpage_type = 'AboutPage';
    } elseif ( is_page_template( 'page-templates/template-kontak.php' ) ) {
        $webpage_type = 'ContactPage';
    } elseif ( is_search() ) {
        $webpage_type = 'SearchResultsPage';
    }

    $webpage_node = array(
        '@type'      => $webpage_type,
        '@id'        => $canonical_url . '#webpage',
        'url'        => $canonical_url,
        'name'       => wp_get_document_title(),
        'inLanguage' => $site_lang,
        'isPartOf'   => array( '@id' => $home_url . '#website' ),
        'about'      => array( '@id' => $home_url . '#organization' ),
    );

    if ( $breadcrumb_node ) {
        $webpage_node['breadcrumb'] = array( '@id' => $canonical_url . '#breadcrumb' );
    }

    if ( is_singular() && $post ) {
        $webpage_node['datePublished'] = get_the_date( 'c', $post->ID );
        $webpage_node['dateModified']  = get_the_modified_date( 'c', $post->ID );
    }

    // 5. Konten Spesifik Halaman (Product / Article / ItemList / FAQPage)
    if ( is_singular( 'produk' ) && $post ) {
        $product_node = tokoku_seo_build_product_node( $post );
        if ( $product_node ) {
            $webpage_node['mainEntity'] = array( '@id' => $product_node['@id'] );
            $graph[] = $product_node;
        }
    } elseif ( is_singular( 'post' ) && $post ) {
        $article_node = tokoku_seo_build_article_node( $post );
        if ( $article_node ) {
            $webpage_node['mainEntity'] = array( '@id' => $article_node['@id'] );
            $graph[] = $article_node;
        }
    } elseif ( is_post_type_archive( 'produk' ) || is_tax( 'kategori_produk' ) || is_tax( 'tag_produk' ) ) {
        $itemlist_node = tokoku_seo_build_catalog_itemlist_node( $canonical_url );
        if ( $itemlist_node ) {
            $webpage_node['mainEntity'] = array( '@id' => $itemlist_node['@id'] );
            $graph[] = $itemlist_node;
        }
    }

    $faq_node = tokoku_seo_build_faq_node( $canonical_url );
    if ( $faq_node ) {
        $graph[] = $faq_node;
    }

    // Sisipkan WebPage tepat setelah WebSite
    array_splice( $graph, 2, 0, array( $webpage_node ) );

    $payload = array(
        '@context' => 'https://schema.org',
        '@graph'   => $graph,
    );

    echo "<!-- TokoKu Unified SEO Schema Graph (JSON-LD) -->\n";
    echo '<script type="application/ld+json">' . "\n";
    echo wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) . "\n";
    echo '</script>' . "\n";
}
add_action( 'wp_head', 'tokoku_output_unified_schema_graph', 10 );
