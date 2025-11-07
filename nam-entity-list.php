<?php
/**
 * Entity list
 *
 * @package           Entity list
 * @author            Noemí Armengod
 * @copyright         2025 Noemí Armengod
 * @license           GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name:       Entity list
 * Description:       Displays a paginated and alphabetically ordered list of members and partner entities via a shortcode.
 * Version:           1.0
 * Author:            Noemí Armengod
 * Author URI:        https://noemiarmengod.info
 * Text Domain:       order-entity-list
 * License:           GPL v2 or later
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 */

 /********** STYLES **********/

function plugin_styles() {
   wp_enqueue_style('styles', plugin_dir_url(__FILE__) . '/css/style.css');
}

add_action('wp_enqueue_scripts', 'plugin_styles');


/********** NEW CPT **********/

add_action( 'init', 'add_cpt_entity_list');

function add_cpt_entity_list() {
     register_post_type( 'entitats',
           array(
               'labels' => array(
                    'name' => __( 'Entitats', 'entity-list' ),
                    'singular_name' => __( 'Entitat', 'entity-list' ),
                    'all_items' => __( 'Totes les entitats', 'entity-list' ),
                    'add_new'  => __( 'Afegir nova', 'entity-list' ),
                    'add_new_item' => __( 'Afegir nova entitat', 'entity-list' ),
                    'edit' => __( 'Editar', 'entity-list' ),
                    'edit_item' => __( 'Editar entitat', 'entity-list' ),
                    'new_item' => __( 'Nova entitat', 'entity-list' ),
                    'view_item' => __( 'Veure entitat', 'entity-list' ),
                    'search_items' => __( 'Cerca entitat', 'entity-list' ), 
                    'not_found' => __( 'No hi ha resultats', 'entity-list' ), 
                    'not_found_in_trash' => __( 'No hi ha resultats', 'entity-list' ),
                 ),

                'description' => __( 'Llistat d\'entitats membres', 'entity-list' ),
                'public' => true,
                'publicly_queryable' => true,
                'exclude_from_search' => true,
                'show_ui' => true,
                'query_var' => true,
                'menu_position' => 8,
                'menu_icon' => 'dashicons-groups',
                'rewrite' => array( 'slug' => 'entitats', 'with_front' => false ),
                'has_archive' => false,
                'capability_type' => 'post',
                'hierarchical' => false,
                'supports' => array('title', 'editor', 'thumbnail'), 
          )
     );
}

/********** CUSTOM FIELDS **********/

add_action( 'add_meta_boxes', 'entity_list_add_custom_meta_box' );

function entity_list_add_custom_meta_box() {
    add_meta_box(
        'entity_details',
        __( 'Detalls de l\'entitat', 'entity-list' ),
        'entity_list_render_meta_box',
        'entitats',
        'normal',
        'default'
    );
}

function entity_list_render_meta_box( $post ) {

    wp_nonce_field( basename( __FILE__ ), 'entity_list_nonce' );

    $representant = get_post_meta( $post->ID, '_entity_representant', true );
    $url = get_post_meta( $post->ID, '_entity_url', true );
    ?>

    <p>
        <label for="entity_representant"><?php _e( 'Representant', 'entity-list' ); ?></label><br />
        <input type="text" name="entity_representant" id="entity_representant" value="<?php echo esc_attr( $representant ); ?>" class="widefat" />
    </p>

    <p>
        <label for="entity_url"><?php _e( 'URL de l\'entitat', 'entity-list' ); ?></label><br />
        <input type="url" name="entity_url" id="entity_url" value="<?php echo esc_attr( $url ); ?>" class="widefat" />
    </p>

    <?php
}

add_action( 'save_post', 'entity_list_save_meta_fields' );

function entity_list_save_meta_fields( $post_id ) {

    if ( ! isset( $_POST['entity_list_nonce'] ) || ! wp_verify_nonce( $_POST['entity_list_nonce'], basename( __FILE__ ) ) ) {
        return $post_id;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return $post_id;
    }

    if ( isset( $_POST['post_type'] ) && 'entitats' === $_POST['post_type'] ) {
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return $post_id;
        }
    }

    if ( isset( $_POST['entity_representant'] ) ) {
        update_post_meta( $post_id, '_entity_representant', sanitize_text_field( $_POST['entity_representant'] ) );
    }

    if ( isset( $_POST['entity_url'] ) ) {
        update_post_meta( $post_id, '_entity_url', esc_url_raw( $_POST['entity_url'] ) );
    }
}




/********** NEWS SHORTCODE **********/

/**
 * Shortcode [llistat_entitats]
 *
 * This shortcode displays a paginated and alphabetically ordered list of members and partner entities without refreshing the page (via AJAX).
 * 
 * @return string               Retorna un shortcode
 * 
 */

 add_shortcode( 'llistat_entitats', 'entity_list_shortcode' );

 // Shortcode
function entity_list_shortcode( $atts ) {
    ob_start();
    ?>

    <div id="entitats-container">
        <?php entity_list_render_results( 1, '' ); ?>
    </div>

    <script>
        let currentLetter = '';
        let currentPage = 1;

        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('entitats-ajax-page')) {
                e.preventDefault();
                currentPage = e.target.dataset.page;
                loadEntitats(currentPage, currentLetter);
            }

            if (e.target.classList.contains('entitats-filter-letter')) {
                e.preventDefault();
                currentLetter = e.target.dataset.letter === 'all' ? '' : e.target.dataset.letter;
                currentPage = 1;
                loadEntitats(currentPage, currentLetter);
            }
        });

        function loadEntitats(page, letter) {
            let url = '<?php echo admin_url( 'admin-ajax.php' ); ?>?action=entity_list_ajax&page=' + page + '&letter=' + letter;
            fetch(url)
                .then(res => res.text())
                .then(html => {
                    document.getElementById('entitats-container').innerHTML = html;
                });
        }
    </script>

    <?php
    return ob_get_clean();
}


// Index results
function entity_list_render_results( $paged, $letter = '' ) {
    $args = array(
        'post_type' => 'entitats',
        'posts_per_page' => 10,
        'orderby' => 'title',
        'order' => 'ASC',
        'paged' => $paged,
    );

    if ( $letter !== '' ) {
        $args['title_like'] = $letter; 
    }

    add_filter( 'posts_where', 'entity_list_filter_title_like', 10, 2 );
    $query = new WP_Query( $args );
    remove_filter( 'posts_where', 'entity_list_filter_title_like', 10, 2 );

    if ( $query->have_posts() ) {
        echo '<div class="entitats-list">';
        while ( $query->have_posts() ) {
            $query->the_post();

            $representant = get_post_meta( get_the_ID(), '_entity_representant', true );
            $url = get_post_meta( get_the_ID(), '_entity_url', true );

            echo '<div class="entitat">';
               echo '<div class="entitat-content">';
               echo '<h3>' . get_the_title() . '</h3>';
               echo '<div>' . get_the_content() . '</div>';
                if ( $representant ) {
                    echo '<p><strong>' . __( 'Representant:', 'entity-list' ) . '</strong> ' . esc_html( $representant ) . '</p>';
                }   
                 if ( $url ) {
                    echo '<p><a href="' . esc_url( $url ) . '" target="_blank">' . esc_html( $url ) . '</a></p>';
                }
               echo '</div>';

                if ( has_post_thumbnail() ) {
                    echo '<div class="entitat-image">';
                    echo get_the_post_thumbnail( get_the_ID(), 'medium' ); // o 'thumbnail', 'large', etc.
                    echo '</div>';
                }
            echo '</div>';
        }
        echo '</div>';

       if ( $query->max_num_pages > 1 ) {
          echo '<div class="entitats-pagination">';
          for ( $i = 1; $i <= $query->max_num_pages; $i++ ) {
               echo '<a href="#" class="entitats-ajax-page" data-page="' . $i . '">' . $i . '</a> ';
          }
          echo '</div>';
}


        wp_reset_postdata();
    } else {
        echo '<p>' . __( 'No s\'han trobat entitats.', 'entity-list' ) . '</p>';
    }
}

// Alphabetical filter
function entity_list_filter_title_like( $where, $query ) {
    global $wpdb;
    if ( isset( $query->query_vars['title_like'] ) && ! empty( $query->query_vars['title_like'] ) ) {
        $first_letter = esc_sql( $query->query_vars['title_like'] );
        $where .= " AND {$wpdb->posts}.post_title LIKE '{$first_letter}%'";
    }
    return $where;
}


add_action( 'wp_ajax_entity_list_ajax', 'entity_list_ajax_handler' );
add_action( 'wp_ajax_nopriv_entity_list_ajax', 'entity_list_ajax_handler' );

function entity_list_ajax_handler() {
    $paged = isset( $_GET['page'] ) ? absint( $_GET['page'] ) : 1;
    $letter = isset( $_GET['letter'] ) ? sanitize_text_field( $_GET['letter'] ) : '';
    entity_list_render_results( $paged, $letter );
    wp_die();
}

