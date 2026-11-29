<?php
/**
 * Custom Meta Boxes for Produk CPT
 * Fields: harga, harga diskon, berat, stok
 *
 * @package TokoKu
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Menambahkan Meta Box ke Halaman Edit Produk
 * Meta box adalah area input khusus di bawah/samping editor utama.
 * Ini mendaftarkan meta box "Detail Produk" pada CPT "produk".
 */
function tokoku_add_produk_meta_boxes() {
    add_meta_box(
        'tokoku_produk_details',
        __( 'Detail Produk', 'tokoku' ),
        'tokoku_produk_meta_box_callback',
        'produk',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'tokoku_add_produk_meta_boxes' );

/**
 * Callback Meta Box - Menampilkan Form Input
 * Fungsi ini merender struktur HTML (tab dan input field) untuk meta box.
 * Mengambil data meta yang sudah ada (jika ada) dan menampilkannya di form.
 */
function tokoku_produk_meta_box_callback( $post ) {
    wp_nonce_field( 'tokoku_save_produk_meta', 'tokoku_produk_nonce' );
    wp_nonce_field( 'tokoku_save_gallery', 'tokoku_gallery_nonce' );

    // Get all values
    $harga             = get_post_meta( $post->ID, '_produk_harga', true );
    $harga_diskon      = get_post_meta( $post->ID, '_produk_harga_diskon', true );
    $multi_pilihan     = get_post_meta( $post->ID, '_produk_multi_pilihan', true );
    $multi_harga       = get_post_meta( $post->ID, '_produk_multi_harga', true );

    $sku               = get_post_meta( $post->ID, '_produk_sku', true );
    $warna             = get_post_meta( $post->ID, '_produk_pilihan_warna', true );
    $catatan           = get_post_meta( $post->ID, '_produk_catatan', true );
    $stok              = get_post_meta( $post->ID, '_produk_stok', true );
    $jumlah_stok       = get_post_meta( $post->ID, '_produk_jumlah_stok', true );
    $label_khusus      = trim( (string) get_post_meta( $post->ID, '_produk_label_khusus', true ) );
    $label_khusus_icon = trim( (string) get_post_meta( $post->ID, '_produk_label_khusus_icon', true ) );
    $berat             = get_post_meta( $post->ID, '_produk_berat', true );
    $wa_text           = get_post_meta( $post->ID, '_produk_whatsapp_text', true );
    $rating            = get_post_meta( $post->ID, '_produk_rating', true );
    $review_count      = get_post_meta( $post->ID, '_produk_review_count', true );

    // Normalisasi nilai kosong yang sebelumnya tersimpan sebagai 0 akibat intval('')
    if ( '0' === (string) $harga || 0 === $harga ) {
        $harga = '';
    }
    if ( '0' === (string) $harga_diskon || 0 === $harga_diskon ) {
        $harga_diskon = '';
    }
    if ( '0' === (string) $review_count || 0 === $review_count ) {
        $review_count = '';
    }
    if ( '0' === (string) $jumlah_stok && 'habis' !== $stok ) {
        $jumlah_stok = '';
    }

    // Default Label Khusus: "Tanpa Label" jika teks label kosong
    if ( '' === $label_khusus ) {
        $label_khusus_icon = '';
    } elseif ( '' === $label_khusus_icon ) {
        $label_khusus_icon = 'dashicons-star-filled';
    }

    $gallery_ids    = get_post_meta( $post->ID, '_produk_gallery', true );
    $video_url      = get_post_meta( $post->ID, '_produk_video', true );
    
    $marketplace_shopee    = get_post_meta( $post->ID, '_produk_marketplace_shopee', true );
    $marketplace_tokopedia = get_post_meta( $post->ID, '_produk_marketplace_tokopedia', true );
    $marketplace_lazada    = get_post_meta( $post->ID, '_produk_marketplace_lazada', true );
    $marketplace_tiktok    = get_post_meta( $post->ID, '_produk_marketplace_tiktok', true );
    $marketplace_bukalapak = get_post_meta( $post->ID, '_produk_marketplace_bukalapak', true );
    $marketplace_blibli    = get_post_meta( $post->ID, '_produk_marketplace_blibli', true );
    $marketplace_lainnya   = get_post_meta( $post->ID, '_produk_marketplace_lainnya', true );

    ?>
    <style>
        .tokoku-tabs-container {
            margin: -12px -12px -12px -12px;
            display: flex;
            background: #fff;
            min-height: 450px;
        }
        .tokoku-tabs-nav {
            width: 180px;
            background: #f0f0f1;
            border-right: 1px solid #dcdcde;
            flex-shrink: 0;
        }
        .tokoku-tab-item {
            padding: 15px;
            cursor: pointer;
            border-bottom: 1px solid #dcdcde;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #50575e;
            transition: all 0.2s;
        }
        .tokoku-tab-item:hover {
            background: #e0e0e0;
            color: #2271b1;
        }
        .tokoku-tab-item.active {
            background: #fff;
            color: #2271b1;
            border-right: 4px solid #2271b1;
            margin-right: -1px;
        }
        .tokoku-tabs-content {
            flex-grow: 1;
            padding: 20px;
        }
        .tokoku-tab-panel {
            display: none;
        }
        .tokoku-tab-panel.active {
            display: block;
        }
        .tokoku-meta-field {
            margin-bottom: 15px;
        }
        .tokoku-meta-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            font-size: 13px;
        }
        .tokoku-meta-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .tokoku-meta-icon {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: #949494;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 2;
        }
        .tokoku-meta-field input[type="text"],
        .tokoku-meta-field input[type="number"],
        .tokoku-meta-field input[type="url"],
        .tokoku-meta-field select,
        .tokoku-meta-field textarea {
            box-sizing: border-box;
            width: 100%;
            min-height: 38px;
            padding: 7px 12px 7px 36px;
            border: 1px solid #dcdcde;
            border-radius: 6px;
            font-size: 13px;
            line-height: 1.4;
            background-color: #fff;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }
        .tokoku-meta-field input[type="text"]:focus,
        .tokoku-meta-field input[type="number"]:focus,
        .tokoku-meta-field input[type="url"]:focus,
        .tokoku-meta-field select:focus,
        .tokoku-meta-field textarea:focus {
            border-color: #2271b1;
            box-shadow: 0 0 0 1px #2271b1;
            outline: none;
        }
        .tokoku-meta-field textarea {
            padding-left: 12px;
            min-height: 80px;
        }
        .tokoku-meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 782px) {
            .tokoku-tabs-container {
                flex-direction: column;
            }
            .tokoku-tabs-nav {
                width: 100%;
                display: flex;
                overflow-x: auto;
                border-right: none;
                border-bottom: 1px solid #dcdcde;
            }
            .tokoku-tab-item {
                white-space: nowrap;
                border-bottom: none;
                border-right: 1px solid #dcdcde;
            }
            .tokoku-tab-item.active {
                border-right: 1px solid #dcdcde;
                border-bottom: 3px solid #2271b1;
                margin-right: 0;
            }
            .tokoku-meta-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
        }
        .tokoku-gallery-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }
        .tokoku-gallery-item {
            position: relative;
            width: 70px;
            height: 70px;
        }
        .tokoku-gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        }
        .tokoku-remove-gallery-img {
            position: absolute;
            top: -6px;
            right: -6px;
            background: #dc2626;
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            transition: transform 0.2s;
        }
        .tokoku-remove-gallery-img:hover {
            transform: scale(1.15);
            background: #b91c1c;
        }
        #tokoku-add-gallery-btn {
            background: #eff6ff !important;
            border: 1.5px solid #bfdbfe !important;
            color: #007bff !important;
            border-radius: 8px !important;
            padding: 8px 16px !important;
            font-weight: 700 !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            cursor: pointer !important;
            transition: all 0.2s ease !important;
            box-shadow: 0 1px 2px rgba(0, 123, 255, 0.08) !important;
        }
        #tokoku-add-gallery-btn:hover {
            background: #007bff !important;
            border-color: #007bff !important;
            color: #fff !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(0, 123, 255, 0.25) !important;
        }
        /* Special Label Styling (Neutral when "Tanpa Label", Highlighted when active) */
        .special-label-row {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        #tokoku_label_khusus_icon {
            padding-left: 10px !important;
            width: 100%;
            border-radius: 6px;
            border: 1px solid #dcdcde;
            font-weight: 600;
            color: #3c434a;
            background-color: #f8fafc;
        }
        #tokoku_label_khusus {
            padding-left: 36px !important;
            font-weight: 600;
        }
        .special-label-field.has-active-label #tokoku_label_khusus_icon {
            border: 1.5px solid #f59e0b !important;
            background-color: #fffbeb !important;
            color: #92400e !important;
        }
        .special-label-field.has-active-label #tokoku_label_khusus {
            background-color: #fff9eb !important;
            border: 1.5px solid #ffa000 !important;
            color: #7a5100 !important;
            font-weight: 700 !important;
        }
        .special-label-field .tokoku-meta-icon {
            color: #94a3b8;
            z-index: 5;
        }
        .special-label-field.has-active-label .tokoku-meta-icon {
            color: #ffa000 !important;
        }
    </style>

    <div class="tokoku-tabs-container">
        <div class="tokoku-tabs-nav">
            <div class="tokoku-tab-item active" data-tab="tab-harga">
                <span class="dashicons dashicons-money-alt"></span><span class="tokoku-btn-text"><?php _e( 'Harga Produk', 'tokoku' ); ?></span>
            </div>
            <div class="tokoku-tab-item" data-tab="tab-detail">
                <span class="dashicons dashicons-admin-generic"></span><span class="tokoku-btn-text"><?php _e( 'Detail', 'tokoku' ); ?></span>
            </div>
            <div class="tokoku-tab-item" data-tab="tab-galeri">
                <span class="dashicons dashicons-images-alt2"></span><span class="tokoku-btn-text"><?php _e( 'Galeri', 'tokoku' ); ?></span>
            </div>
            <div class="tokoku-tab-item" data-tab="tab-marketplace">
                <span class="dashicons dashicons-cart"></span><span class="tokoku-btn-text"><?php _e( 'Marketplace', 'tokoku' ); ?></span>
            </div>
        </div>

        <div class="tokoku-tabs-content">
            <!-- Tab 1: Harga -->
            <div id="tab-harga" class="tokoku-tab-panel active">
                <div class="tokoku-meta-grid">
                    <div class="tokoku-meta-field">
                        <label for="tokoku_harga"><?php _e( 'Harga Terkini', 'tokoku' ); ?></label>
                        <div class="tokoku-meta-input-wrapper">
                            <span class="tokoku-meta-icon"><span class="dashicons dashicons-tag"></span></span>
                            <input type="number" id="tokoku_harga" name="_produk_harga" value="<?php echo esc_attr( $harga ); ?>">
                        </div>
                    </div>
                    <div class="tokoku-meta-field">
                        <label for="tokoku_harga_diskon"><?php _e( 'Harga Coret', 'tokoku' ); ?></label>
                        <div class="tokoku-meta-input-wrapper">
                            <span class="tokoku-meta-icon"><span class="dashicons dashicons-dismiss"></span></span>
                            <input type="number" id="tokoku_harga_diskon" name="_produk_harga_diskon" value="<?php echo esc_attr( $harga_diskon ); ?>">
                        </div>
                    </div>
                </div>
                <div class="tokoku-meta-grid">
                    <div class="tokoku-meta-field">
                        <label for="tokoku_multi_pilihan"><?php _e( 'Multi Pilihan', 'tokoku' ); ?></label>
                        <textarea id="tokoku_multi_pilihan" name="_produk_multi_pilihan" placeholder="Contoh: S, M, L"><?php echo esc_textarea( $multi_pilihan ); ?></textarea>
                    </div>
                    <div class="tokoku-meta-field">
                        <label for="tokoku_multi_harga"><?php _e( 'Multi Harga', 'tokoku' ); ?></label>
                        <textarea id="tokoku_multi_harga" name="_produk_multi_harga" placeholder="Contoh: 1000, 2000"><?php echo esc_textarea( $multi_harga ); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Detail -->
            <div id="tab-detail" class="tokoku-tab-panel">
                <div class="tokoku-meta-grid">
                    <div class="tokoku-meta-field">
                        <label for="tokoku_warna"><?php _e( 'Pilihan Warna', 'tokoku' ); ?></label>
                        <div class="tokoku-meta-input-wrapper">
                            <span class="tokoku-meta-icon"><span class="dashicons dashicons-art"></span></span>
                            <input type="text" id="tokoku_warna" name="_produk_pilihan_warna" value="<?php echo esc_attr( $warna ); ?>">
                        </div>
                    </div>
                    <div class="tokoku-meta-field">
                        <label for="tokoku_sku"><?php _e( 'Kode Produk / SKU', 'tokoku' ); ?></label>
                        <div class="tokoku-meta-input-wrapper">
                            <span class="tokoku-meta-icon"><span class="dashicons dashicons-nametag"></span></span>
                            <input type="text" id="tokoku_sku" name="_produk_sku" value="<?php echo esc_attr( $sku ); ?>" placeholder="Contoh: PLK-001">
                        </div>
                    </div>
                </div>
                <div class="tokoku-meta-grid">
                    <div class="tokoku-meta-field">
                        <label for="tokoku_stok"><?php _e( 'Ketersediaan', 'tokoku' ); ?></label>
                        <div class="tokoku-meta-input-wrapper">
                            <span class="tokoku-meta-icon"><span class="dashicons dashicons-archive"></span></span>
                            <select id="tokoku_stok" name="_produk_stok">
                                <option value="tersedia" <?php selected( $stok, 'tersedia' ); ?>><?php _e( 'Tersedia', 'tokoku' ); ?></option>
                                <option value="habis" <?php selected( $stok, 'habis' ); ?>><?php _e( 'Habis', 'tokoku' ); ?></option>
                                <option value="preorder" <?php selected( $stok, 'preorder' ); ?>><?php _e( 'Pre Order', 'tokoku' ); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="tokoku-meta-field">
                        <label for="tokoku_jumlah_stok"><?php _e( 'Jumlah Stok', 'tokoku' ); ?></label>
                        <div class="tokoku-meta-input-wrapper">
                            <span class="tokoku-meta-icon"><span class="dashicons dashicons-chart-bar"></span></span>
                            <input type="number" id="tokoku_jumlah_stok" name="_produk_jumlah_stok" value="<?php echo esc_attr( $jumlah_stok ); ?>">
                        </div>
                    </div>
                </div>
                <div class="tokoku-meta-grid">
                    <div class="tokoku-meta-field">
                        <label for="tokoku_berat"><?php _e( 'Berat Produk', 'tokoku' ); ?></label>
                        <div class="tokoku-meta-input-wrapper">
                            <span class="tokoku-meta-icon"><span class="dashicons dashicons-performance"></span></span>
                            <input type="text" id="tokoku_berat" name="_produk_berat" value="<?php echo esc_attr( $berat ); ?>" placeholder="Contoh: 500 gram">
                        </div>
                    </div>
                    <?php $has_active_label = ( '' !== $label_khusus && '' !== $label_khusus_icon ); ?>
                    <div class="tokoku-meta-field special-label-field <?php echo $has_active_label ? 'has-active-label' : ''; ?>" id="tokoku-special-label-field">
                        <label for="tokoku_label_khusus_icon"><?php _e( 'Label Khusus', 'tokoku' ); ?></label>
                        <div class="special-label-row">
                            <div class="tokoku-meta-input-wrapper" style="flex: 0 0 155px;">
                                <select id="tokoku_label_khusus_icon" name="_produk_label_khusus_icon">
                                    <option value="" <?php selected( $label_khusus_icon, '' ); ?>><?php _e( 'Tanpa Label', 'tokoku' ); ?></option>
                                    <option value="dashicons-star-filled" <?php selected( $label_khusus_icon, 'dashicons-star-filled' ); ?>>⭐ Bintang</option>
                                    <option value="dashicons-heart" <?php selected( $label_khusus_icon, 'dashicons-heart' ); ?>>❤️ Hati</option>
                                    <option value="dashicons-awards" <?php selected( $label_khusus_icon, 'dashicons-awards' ); ?>>🏆 Penghargaan</option>
                                    <option value="dashicons-yes" <?php selected( $label_khusus_icon, 'dashicons-yes' ); ?>>✅ Centang</option>
                                    <option value="dashicons-megaphone" <?php selected( $label_khusus_icon, 'dashicons-megaphone' ); ?>>📢 Pengumuman</option>
                                    <option value="dashicons-tag" <?php selected( $label_khusus_icon, 'dashicons-tag' ); ?>>🏷️ Tag</option>
                                    <option value="dashicons-store" <?php selected( $label_khusus_icon, 'dashicons-store' ); ?>>🏬 Toko</option>
                                    <option value="dashicons-bell" <?php selected( $label_khusus_icon, 'dashicons-bell' ); ?>>🔔 Lonceng</option>
                                    <option value="dashicons-shield" <?php selected( $label_khusus_icon, 'dashicons-shield' ); ?>>🛡️ Perisai</option>
                                    <option value="dashicons-thumbs-up" <?php selected( $label_khusus_icon, 'dashicons-thumbs-up' ); ?>>👍 Jempol</option>
                                </select>
                            </div>
                            <div class="tokoku-meta-input-wrapper" style="flex: 1;">
                                <?php $preview_icon = $has_active_label ? esc_attr( $label_khusus_icon ) : 'dashicons-tag'; ?>
                                <span class="tokoku-meta-icon"><span class="dashicons <?php echo $preview_icon; ?>" id="tokoku-label-icon-preview"></span></span>
                                <input type="text" id="tokoku_label_khusus" name="_produk_label_khusus" value="<?php echo esc_attr( $label_khusus ); ?>" placeholder="<?php esc_attr_e( 'Tanpa Label (Ketik misal: Terlaris!)', 'tokoku' ); ?>">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="tokoku-meta-field">
                    <label for="tokoku_catatan"><?php _e( 'Catatan', 'tokoku' ); ?></label>
                    <?php 
                    wp_editor( $catatan, 'tokokucatatan', array(
                        'textarea_name' => '_produk_catatan',
                        'media_buttons' => false,
                        'textarea_rows' => 6,
                        'tinymce'       => array(
                            'toolbar1' => 'bold,italic,underline,separator,bullist,numlist,separator,link,unlink',
                        ),
                    ) ); 
                    ?>
                </div>
                <div class="tokoku-meta-field">
                    <label for="tokoku_wa_text"><?php _e( 'Pesan WhatsApp Khusus', 'tokoku' ); ?></label>
                    <textarea id="tokoku_wa_text" name="_produk_whatsapp_text"><?php echo esc_textarea( $wa_text ); ?></textarea>
                </div>
                <div class="tokoku-meta-grid" style="margin-top: 15px; padding-top: 15px; border-top: 1px dashed #dcdcde;">
                    <div class="tokoku-meta-field">
                        <label for="tokoku_rating"><?php _e( 'Rating Bintang Produk (SEO Google)', 'tokoku' ); ?></label>
                        <div class="tokoku-meta-input-wrapper">
                            <span class="tokoku-meta-icon"><span class="dashicons dashicons-star-filled" style="color: #f59e0b;"></span></span>
                            <input type="number" id="tokoku_rating" name="_produk_rating" step="0.1" min="1" max="5" value="<?php echo esc_attr( $rating ); ?>" placeholder="Contoh: 4.9 (Kosongkan untuk default)">
                        </div>
                        <p class="tokoku-tip" style="font-size: 11px; color: #64748b; margin-top: 4px;"><?php _e( 'Nilai rating 1.0 – 5.0 untuk Google Rich Snippets.', 'tokoku' ); ?></p>
                    </div>
                    <div class="tokoku-meta-field">
                        <label for="tokoku_review_count"><?php _e( 'Jumlah Ulasan (Review Count)', 'tokoku' ); ?></label>
                        <div class="tokoku-meta-input-wrapper">
                            <span class="tokoku-meta-icon"><span class="dashicons dashicons-admin-comments" style="color: #007bff;"></span></span>
                            <input type="number" id="tokoku_review_count" name="_produk_review_count" min="1" value="<?php echo esc_attr( $review_count ); ?>" placeholder="Contoh: 28 (Kosongkan untuk default)">
                        </div>
                        <p class="tokoku-tip" style="font-size: 11px; color: #64748b; margin-top: 4px;"><?php _e( 'Membantu Google menampilkan ulasan terverifikasi dan memenuhi schema Product.', 'tokoku' ); ?></p>
                    </div>
                </div>
            </div>

            <!-- Tab 3: Galeri -->
            <div id="tab-galeri" class="tokoku-tab-panel">
                <div class="tokoku-meta-field">
                    <label><?php _e( 'Gambar Galeri', 'tokoku' ); ?></label>
                    <div id="tokoku-gallery-images" class="tokoku-gallery-grid">
                        <?php
                        if ( $gallery_ids ) {
                            $ids = explode( ',', $gallery_ids );
                            foreach ( $ids as $id ) {
                                $img = wp_get_attachment_image_src( $id, 'thumbnail' );
                                if ( $img ) {
                                    echo '<div class="tokoku-gallery-item">';
                                    echo '<img src="' . esc_url( $img[0] ) . '">';
                                    echo '<button type="button" class="tokoku-remove-gallery-img" data-id="' . esc_attr( $id ) . '">&times;</button>';
                                    echo '</div>';
                                }
                            }
                        }
                        ?>
                    </div>
                    <input type="hidden" id="tokoku_gallery_ids" name="_produk_gallery" value="<?php echo esc_attr( $gallery_ids ); ?>">
                    <button type="button" id="tokoku-add-gallery-btn" class="button"><span class="dashicons dashicons-plus-alt2"></span><span class="tokoku-btn-text"><?php _e( 'Tambah Foto Galeri', 'tokoku' ); ?></span></button>
                </div>
                <div class="tokoku-meta-field">
                    <label for="tokoku_video"><?php _e( 'Link Video', 'tokoku' ); ?></label>
                    <div class="tokoku-meta-input-wrapper">
                        <span class="tokoku-meta-icon"><span class="dashicons dashicons-video-alt3"></span></span>
                        <input type="text" id="tokoku_video" name="_produk_video" value="<?php echo esc_url( $video_url ); ?>">
                    </div>
                </div>
            </div>

            <!-- Tab 4: Marketplace -->
            <div id="tab-marketplace" class="tokoku-tab-panel">
                <p class="description" style="margin-bottom: 15px;"><?php _e( 'Masukkan link produk Anda di berbagai marketplace.', 'tokoku' ); ?></p>
                
                <div class="tokoku-meta-field">
                    <label for="tokoku_marketplace_shopee"><?php _e( 'Shopee', 'tokoku' ); ?></label>
                    <div class="tokoku-meta-input-wrapper">
                        <span class="tokoku-meta-icon"><span class="dashicons dashicons-cart"></span></span>
                        <input type="url" id="tokoku_marketplace_shopee" name="_produk_marketplace_shopee" value="<?php echo esc_url( $marketplace_shopee ); ?>" placeholder="https://shopee.co.id/nama-produk-i.123.456">
                    </div>
                </div>

                <div class="tokoku-meta-field">
                    <label for="tokoku_marketplace_tokopedia"><?php _e( 'Tokopedia', 'tokoku' ); ?></label>
                    <div class="tokoku-meta-input-wrapper">
                        <span class="tokoku-meta-icon"><span class="dashicons dashicons-store"></span></span>
                        <input type="url" id="tokoku_marketplace_tokopedia" name="_produk_marketplace_tokopedia" value="<?php echo esc_url( $marketplace_tokopedia ); ?>" placeholder="https://www.tokopedia.com/tokoanda/produk-pilihan">
                    </div>
                </div>

                <div class="tokoku-meta-field">
                    <label for="tokoku_marketplace_lazada"><?php _e( 'Lazada', 'tokoku' ); ?></label>
                    <div class="tokoku-meta-input-wrapper">
                        <span class="tokoku-meta-icon"><span class="dashicons dashicons-archive"></span></span>
                        <input type="url" id="tokoku_marketplace_lazada" name="_produk_marketplace_lazada" value="<?php echo esc_url( $marketplace_lazada ); ?>" placeholder="https://www.lazada.co.id/products/nama-produk.html">
                    </div>
                </div>

                <div class="tokoku-meta-field">
                    <label for="tokoku_marketplace_tiktok"><?php _e( 'TikTok Shop', 'tokoku' ); ?></label>
                    <div class="tokoku-meta-input-wrapper">
                        <span class="tokoku-meta-icon"><span class="dashicons dashicons-video-alt3"></span></span>
                        <input type="url" id="tokoku_marketplace_tiktok" name="_produk_marketplace_tiktok" value="<?php echo esc_url( $marketplace_tiktok ); ?>" placeholder="https://shop.tiktok.com/view/product/...">
                    </div>
                </div>

                <div class="tokoku-meta-field">
                    <label for="tokoku_marketplace_bukalapak"><?php _e( 'Bukalapak', 'tokoku' ); ?></label>
                    <div class="tokoku-meta-input-wrapper">
                        <span class="tokoku-meta-icon"><span class="dashicons dashicons-cart"></span></span>
                        <input type="url" id="tokoku_marketplace_bukalapak" name="_produk_marketplace_bukalapak" value="<?php echo esc_url( $marketplace_bukalapak ); ?>" placeholder="https://www.bukalapak.com/p/...">
                    </div>
                </div>

                <div class="tokoku-meta-field">
                    <label for="tokoku_marketplace_blibli"><?php _e( 'Blibli', 'tokoku' ); ?></label>
                    <div class="tokoku-meta-input-wrapper">
                        <span class="tokoku-meta-icon"><span class="dashicons dashicons-cart"></span></span>
                        <input type="url" id="tokoku_marketplace_blibli" name="_produk_marketplace_blibli" value="<?php echo esc_url( $marketplace_blibli ); ?>" placeholder="https://www.blibli.com/p/...">
                    </div>
                </div>

                <div class="tokoku-meta-field">
                    <label for="tokoku_marketplace_lainnya"><?php _e( 'Lainnya', 'tokoku' ); ?></label>
                    <div class="tokoku-meta-input-wrapper">
                        <span class="tokoku-meta-icon"><span class="dashicons dashicons-admin-links"></span></span>
                        <input type="url" id="tokoku_marketplace_lainnya" name="_produk_marketplace_lainnya" value="<?php echo esc_url( $marketplace_lainnya ); ?>" placeholder="https://link-lainnya.com">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        // Navigasi Tab Detail Produk
        $('.tokoku-tab-item').on('click', function() {
            var tabId = $(this).data('tab');
            $('.tokoku-tab-item').removeClass('active');
            $('.tokoku-tab-panel').removeClass('active');
            $(this).addClass('active');
            $('#' + tabId).addClass('active');

            if (tabId === 'tab-detail' && typeof tinyMCE !== 'undefined') {
                setTimeout(function() {
                    var ed = tinyMCE.get('tokokucatatan');
                    if (ed && ed.theme && ed.theme.resizeTo) {
                        ed.theme.resizeTo('100%', 160);
                    }
                }, 60);
            }
        });

        // Sinkronisasi Label Khusus ("Tanpa Label" sebagai Default)
        var $labelSelect = $('#tokoku_label_khusus_icon');
        var $labelInput  = $('#tokoku_label_khusus');
        var $labelField  = $('#tokoku-special-label-field');
        var $labelIcon   = $('#tokoku-label-icon-preview');

        function syncSpecialLabelState(source) {
            var iconVal = $labelSelect.val() || '';
            var textVal = $.trim($labelInput.val() || '');

            if (source === 'select') {
                if (iconVal === '') {
                    // Jika memilih "Tanpa Label", kosongkan teks label
                    $labelInput.val('');
                    textVal = '';
                } else if (textVal === '') {
                    $labelInput.trigger('focus');
                }
            } else if (source === 'input') {
                if (textVal !== '' && iconVal === '') {
                    iconVal = 'dashicons-star-filled';
                    $labelSelect.val(iconVal);
                } else if (textVal === '' && iconVal !== '') {
                    iconVal = '';
                    $labelSelect.val('');
                }
            }

            var isActive = (iconVal !== '' && textVal !== '');
            $labelField.toggleClass('has-active-label', isActive || iconVal !== '');
            $labelIcon.attr('class', 'dashicons ' + (iconVal !== '' ? iconVal : 'dashicons-tag'));
        }

        $labelSelect.on('change', function() {
            syncSpecialLabelState('select');
        });

        $labelInput.on('input', function() {
            syncSpecialLabelState('input');
        });

        // Galeri Produk Media Uploader
        var frame;
        $('#tokoku-add-gallery-btn').on('click', function(e) {
            e.preventDefault();
            if (typeof wp === 'undefined' || !wp.media) {
                return;
            }
            if (frame) { frame.open(); return; }
            frame = wp.media({
                title: '<?php echo esc_js( __( 'Pilih Gambar Galeri', 'tokoku' ) ); ?>',
                multiple: true,
                library: { type: 'image' }
            });
            frame.on('select', function() {
                var selection = frame.state().get('selection');
                var currentIds = $('#tokoku_gallery_ids').val();
                var ids = currentIds ? currentIds.split(',').filter(Boolean) : [];
                selection.each(function(attachment) {
                    attachment = attachment.toJSON();
                    var idStr = String(attachment.id);
                    if (ids.indexOf(idStr) === -1) {
                        ids.push(idStr);
                        var thumb = (attachment.sizes && attachment.sizes.thumbnail) ? attachment.sizes.thumbnail.url : attachment.url;
                        var html = '<div class="tokoku-gallery-item">';
                        html += '<img src="' + thumb + '">';
                        html += '<button type="button" class="tokoku-remove-gallery-img" data-id="' + attachment.id + '">&times;</button>';
                        html += '</div>';
                        $('#tokoku-gallery-images').append(html);
                    }
                });
                $('#tokoku_gallery_ids').val(ids.join(','));
            });
            frame.open();
        });
        $(document).on('click', '.tokoku-remove-gallery-img', function() {
            var removeId = String($(this).data('id'));
            var currentIds = ($('#tokoku_gallery_ids').val() || '').split(',').filter(Boolean);
            currentIds = currentIds.filter(function(id) { return id !== removeId; });
            $('#tokoku_gallery_ids').val(currentIds.join(','));
            $(this).closest('.tokoku-gallery-item').remove();
        });
    });
    </script>
    <?php
}

/**
 * Menyimpan Data Meta Box Produk
 * Dijalankan saat tombol "Simpan/Perbarui" produk diklik.
 * Termasuk pengecekan keamanan (nonce & user capability) serta sanitasi data.
 */
function tokoku_save_produk_meta( $post_id ) {
    // 1. Verifikasi Nonce (Security Check)
    // Mencegah CSRF (Cross-Site Request Forgery). Pastikan request berasal dari form wp-admin.
    if ( ! isset( $_POST['tokoku_produk_nonce'] ) || 
         ! wp_verify_nonce( $_POST['tokoku_produk_nonce'], 'tokoku_save_produk_meta' ) ) {
        return;
    }

    // 2. Mencegah Autosave
    // Jangan simpan meta kustom jika WordPress sedang melakukan penyimpanan otomatis (autosave).
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    // 3. Cek Hak Akses Pengguna (Capability Check)
    // Pastikan user saat ini punya hak (izin) untuk mengedit post ini.
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    // 4. Daftar Field Teks/URL dan Fungsi Sanitasinya
    $fields = array(
        '_produk_sku'                   => 'sanitize_text_field',
        '_produk_berat'                 => 'sanitize_text_field',
        '_produk_stok'                  => 'sanitize_text_field',
        '_produk_whatsapp_text'         => 'sanitize_textarea_field',
        '_produk_multi_pilihan'         => 'sanitize_textarea_field',
        '_produk_multi_harga'           => 'sanitize_textarea_field',
        '_produk_pilihan_warna'         => 'sanitize_text_field',
        '_produk_catatan'               => 'wp_kses_post',
        '_produk_video'                 => 'esc_url_raw',
        '_produk_marketplace_shopee'    => 'esc_url_raw',
        '_produk_marketplace_tokopedia' => 'esc_url_raw',
        '_produk_marketplace_lazada'    => 'esc_url_raw',
        '_produk_marketplace_tiktok'    => 'esc_url_raw',
        '_produk_marketplace_bukalapak' => 'esc_url_raw',
        '_produk_marketplace_blibli'    => 'esc_url_raw',
        '_produk_marketplace_lainnya'   => 'esc_url_raw',
        '_produk_rating'                => 'sanitize_text_field',
    );

    foreach ( $fields as $key => $sanitize_fn ) {
        if ( isset( $_POST[ $key ] ) ) {
            $value = call_user_func( $sanitize_fn, wp_unslash( $_POST[ $key ] ) );
            update_post_meta( $post_id, $key, $value );
        }
    }

    // Field Angka Opsional (Simpan string kosong '' jika dikosongkan agar tidak menjadi 0)
    $positive_int_fields = array( '_produk_harga', '_produk_harga_diskon', '_produk_review_count' );
    foreach ( $positive_int_fields as $int_key ) {
        if ( isset( $_POST[ $int_key ] ) ) {
            $raw_val = trim( (string) wp_unslash( $_POST[ $int_key ] ) );
            $int_val = ( '' !== $raw_val && intval( $raw_val ) > 0 ) ? intval( $raw_val ) : '';
            update_post_meta( $post_id, $int_key, $int_val );
        }
    }

    if ( isset( $_POST['_produk_jumlah_stok'] ) ) {
        $raw_stok = trim( (string) wp_unslash( $_POST['_produk_jumlah_stok'] ) );
        $val_stok = ( '' !== $raw_stok && is_numeric( $raw_stok ) ) ? max( 0, intval( $raw_stok ) ) : '';
        update_post_meta( $post_id, '_produk_jumlah_stok', $val_stok );
    }

    // Label Khusus: jika "Tanpa Label" dipilih atau teks label kosong, bersihkan keduanya
    if ( isset( $_POST['_produk_label_khusus'] ) || isset( $_POST['_produk_label_khusus_icon'] ) ) {
        $lbl_text = isset( $_POST['_produk_label_khusus'] ) ? sanitize_text_field( wp_unslash( $_POST['_produk_label_khusus'] ) ) : '';
        $lbl_icon = isset( $_POST['_produk_label_khusus_icon'] ) ? sanitize_text_field( wp_unslash( $_POST['_produk_label_khusus_icon'] ) ) : '';

        if ( '' === $lbl_text || '' === $lbl_icon ) {
            update_post_meta( $post_id, '_produk_label_khusus', '' );
            update_post_meta( $post_id, '_produk_label_khusus_icon', '' );
        } else {
            update_post_meta( $post_id, '_produk_label_khusus', $lbl_text );
            update_post_meta( $post_id, '_produk_label_khusus_icon', $lbl_icon );
        }
    }

    // 5. Simpan Galeri secara terpisah karena menggunakan nonce berbeda
    if ( isset( $_POST['tokoku_gallery_nonce'] ) && 
         wp_verify_nonce( $_POST['tokoku_gallery_nonce'], 'tokoku_save_gallery' ) ) {
        if ( isset( $_POST['_produk_gallery'] ) ) {
            $gallery = sanitize_text_field( $_POST['_produk_gallery'] );
            update_post_meta( $post_id, '_produk_gallery', $gallery );
        }
    }
}
add_action( 'save_post_produk', 'tokoku_save_produk_meta' );

/**
 * Fungsi Bantuan (Helper): Mengambil Format Harga
 * Menghitung dan merender HTML untuk harga, termasuk membandingkan harga normal (coret)
 * dengan harga diskon (terkini).
 */
function tokoku_get_harga( $post_id = null ) {
    if ( ! $post_id ) {
        $post_id = get_the_ID();
    }

    $harga        = get_post_meta( $post_id, '_produk_harga', true );
    $harga_diskon = get_post_meta( $post_id, '_produk_harga_diskon', true ); // Harga Coret (Original)
    $mata_uang    = get_theme_mod( 'tokoku_currency', 'Rp' );

    if ( ! $harga ) {
        return '<span class="price-contact">' . esc_html__( 'Hubungi Kami', 'tokoku' ) . '</span>';
    }

    $output = '';
    
    // If Harga Coret (original) exists and is higher than current price
    if ( $harga_diskon && (float)$harga_diskon > (float)$harga ) {
        $output .= '<span class="price-current">' . esc_html( $mata_uang ) . ' ' . esc_html( number_format( (float)$harga, 0, ',', '.' ) ) . '</span>';
        $output .= ' <span class="price-original">' . esc_html( $mata_uang ) . ' ' . esc_html( number_format( (float)$harga_diskon, 0, ',', '.' ) ) . '</span>';
    } else {
        $output .= '<span class="price-current">' . esc_html( $mata_uang ) . ' ' . esc_html( number_format( (float)$harga, 0, ',', '.' ) ) . '</span>';
    }

    return $output;
}


/**
 * Fungsi Bantuan (Helper): Mengambil Status Stok
 * Menerjemahkan nilai stok (tersedia, habis, preorder) menjadi array yang berisi label
 * bahasa Indonesia dan kelas CSS-nya.
 */
function tokoku_get_stok_status( $post_id = null ) {
    if ( ! $post_id ) {
        $post_id = get_the_ID();
    }
    
    $stok = get_post_meta( $post_id, '_produk_stok', true );
    
    if ( ! $stok ) {
        $stok = 'tersedia';
    }

    $statuses = array(
        'tersedia' => array( 'label' => __( 'Tersedia', 'tokoku' ), 'class' => 'stok-tersedia' ),
        'habis'    => array( 'label' => __( 'Habis', 'tokoku' ), 'class' => 'stok-habis' ),
        'preorder' => array( 'label' => __( 'Pre-Order', 'tokoku' ), 'class' => 'stok-preorder' ),
    );

    return isset( $statuses[ $stok ] ) ? $statuses[ $stok ] : $statuses['tersedia'];
}
