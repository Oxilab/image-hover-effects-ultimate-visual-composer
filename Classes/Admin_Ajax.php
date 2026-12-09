<?php

namespace OXI_FLIP_BOX_PLUGINS\Classes;

/**
 * Description of Admin_Ajax
 *
 * @author biplo
 */
class Admin_Ajax {


    /**
     * Define $wpdb
     *
     * @since 3.1.0
     */
    public $wpdb;

    /**
     * Database Parent Table
     *
     * @since 3.1.0
     */
    public $parent_table;

    /**
     * Database Import Table
     *
     * @since 3.1.0
     */
    public $import_table;

	// instance container
	private static $instance = null;

    /**
     * The only methods the oxi_flip_box_data request may call by name
     * (audit 2026-12-09: any method of this class could be reached before).
     *
     * @since 3.1.3
     */
    const ACTIONS = [
        'oxi_flipbox_support_massage',
        'oxi_addons_pre_loader',
        'addons_rearrange',
        'create_flip',
        'oxi_addons_user_permission',
        'oxi_addons_font_awesome',
        'oxi_addons_google_font',
        'oxi_flipbox_delete_data_on_uninstall',
        'oxi_flipbox_delete_all_data',
        'shortcode_active',
        'shortcode_delete',
        'shortcode_deactive',
        'get_shortcode_export',
    ];

    /**
     * Database Import Table
     *
     * @since 3.1.0
     */
    public $child_table;

    public static function instance() {
        if ( self::$instance == null ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function validate_post( $rawdata ) {
        if ( is_array( $rawdata ) ) :
            $rawdata = array_map( [ $this, 'allowed_html' ], $rawdata );
        else :
            $rawdata = sanitize_text_field( $rawdata );
        endif;
        return $rawdata;
    }


    /**
     * Admin Settings
     * @return void
     */
    public function oxi_flipbox_support_massage( $data = '', $styleid = '', $itemid = '' ) {

        if ( ! current_user_can( 'manage_options' ) ) :
            return wp_die( 'You do not have permission.' );
        endif;
        $rawdata = json_decode( stripslashes( $data ), true );
        $value = sanitize_text_field( $rawdata['value'] );
        update_option( 'oxi_flipbox_support_massage', $value );
        echo '<span class="oxi-confirmation-success"></span>';
        return;
    }

    /**
     * Admin Settings
     * @return void
     */
    public function oxi_addons_pre_loader( $data = '', $styleid = '', $itemid = '' ) {

        if ( ! current_user_can( 'manage_options' ) ) :
            return wp_die( 'You do not have permission.' );
        endif;
        $rawdata = json_decode( stripslashes( $data ), true );
        $value = sanitize_text_field( $rawdata['value'] );
        update_option( 'oxi_addons_pre_loader', $value );
        echo '<span class="oxi-confirmation-success"></span>';
        return;
    }

    public function addons_rearrange( $data = '', $styleid = '', $itemid = '' ) {
        $user_permission = $this->check_user_permission();
        if ( ! current_user_can( $user_permission ) ) :
            return wp_die( 'You do not have permission.' );
        endif;
        // Items of the flip box being edited only (3.1.3): each id must be a
        // number, belong to that flip box and to a Flipbox row. Re-inserting
        // keeps the type column, so the item stays Flipbox's.
        $styleid = (int) $styleid;
        foreach ( explode( ',', (string) $data ) as $value ) {
            $value = (int) $value;
            if ( $value <= 0 ) :
                continue;
            endif;
            $data = $this->wpdb->get_row( $this->wpdb->prepare( "SELECT l.* FROM {$this->child_table} l INNER JOIN {$this->parent_table} p ON p.id = l.styleid WHERE l.id = %d AND p.type = %s", $value, 'flip' ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL -- table names come from $wpdb->prefix, values go through prepare().
            if ( ! $data || ( $styleid && (int) $data['styleid'] !== $styleid ) ) :
                continue;
            endif;
            $this->wpdb->query( $this->wpdb->prepare( "INSERT INTO {$this->child_table} (styleid, type, files, css) VALUES (%d, %s, %s, %s)", [ $data['styleid'], (string) $data['type'], (string) $data['files'], (string) $data['css'] ] ) ); // phpcs:ignore WordPress.DB.PreparedSQL -- table names come from $wpdb->prefix, values go through prepare().
            $redirect_id = $this->wpdb->insert_id;
            if ( $redirect_id == 0 ) {
                return;
            }
            $this->wpdb->query( $this->wpdb->prepare( "DELETE FROM $this->child_table WHERE id = %d", $value ) ); // phpcs:ignore WordPress.DB.PreparedSQL -- table names come from $wpdb->prefix, values go through prepare().
        }
        echo 'success';
        return;
    }

    public function create_flip( $data = '', $styleid = '', $itemid = '' ) {
        $user_permission = $this->check_user_permission();
        if ( ! current_user_can( $user_permission ) ) :
            return wp_die( 'You do not have permission.' );
        endif;
        if ( ! empty( $styleid ) ) :
            if ( ! (int) $styleid ) :
                return;
            endif;
            // Flipbox's own rows only: the table is shared with other Oxilab plugins (3.1.3).
            $newdata = $this->wpdb->get_row( $this->wpdb->prepare( 'SELECT * FROM ' . $this->parent_table . ' WHERE id = %d AND type = %s', $styleid, 'flip' ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL -- table names come from $wpdb->prefix, values go through prepare().
            if ( ! $newdata ) :
                return;
            endif;
            $this->wpdb->query( $this->wpdb->prepare( "INSERT INTO {$this->parent_table} (name, type, style_name, css) VALUES ( %s, %s, %s, %s)", [ $data, 'flip', $newdata['style_name'], $newdata['css'] ] ) );
            $redirect_id = $this->wpdb->insert_id;
            if ( $redirect_id > 0 ) :
                $child = $this->wpdb->get_results( $this->wpdb->prepare( "SELECT * FROM $this->child_table WHERE styleid = %d ORDER by id ASC", $styleid ), ARRAY_A );
                foreach ( $child as $value ) {
                    $this->wpdb->query( $this->wpdb->prepare( "INSERT INTO {$this->child_table} (styleid, type, files, css) VALUES (%d, %s, %s, %s)", [ $redirect_id, 'flip', $value['files'], $value['css'] ] ) );
                }
                echo admin_url( "admin.php?page=oxi-flip-box-ultimate-new&styleid=$redirect_id" );
            endif;
        else :
            $params = $this->validate_post( json_decode( stripslashes( $data ), true ) );
            if ( ! isset( $params['style']['plugin'] ) || $params['style']['plugin'] != 'flipbox' ) :
                return;
            endif;
            $newname = $params['name'];
            $rawdata = $params['style'];
            $style = isset( $rawdata['style'] ) && is_array( $rawdata['style'] ) ? $rawdata['style'] : [];
            $child = isset( $rawdata['child'] ) && is_array( $rawdata['child'] ) ? $rawdata['child'] : [];
            // The template name becomes a class name, so only the plugin's own
            // "styleN" names are stored (3.1.3).
            $template = \OXI_FLIP_BOX_PLUGINS\Page\Public_Render::template( isset( $style['style_name'] ) ? $style['style_name'] : '' );
            if ( '' === $template ) :
                return;
            endif;
            $style['style_name'] = strtolower( $template );
            $style['css']        = isset( $style['css'] ) && is_string( $style['css'] ) ? $style['css'] : '';
            $this->wpdb->query( $this->wpdb->prepare( "INSERT INTO {$this->parent_table} (name, type, style_name, css) VALUES ( %s, %s, %s, %s)", [ $newname, 'flip', $style['style_name'], $style['css'] ] ) );
            $redirect_id = $this->wpdb->insert_id;
            if ( $redirect_id > 0 ) :
                foreach ( $child as $value ) {
                    if ( ! is_array( $value ) ) :
                        continue;
                    endif;
                    $this->wpdb->query( $this->wpdb->prepare( "INSERT INTO {$this->child_table} (styleid, type, files, css) VALUES (%d, %s, %s, %s)", [ $redirect_id, 'flip', isset( $value['files'] ) ? (string) $value['files'] : '', isset( $value['css'] ) ? (string) $value['css'] : '' ] ) ); // phpcs:ignore WordPress.DB.PreparedSQL -- table names come from $wpdb->prefix, values go through prepare().
                }
                echo admin_url( "admin.php?page=oxi-flip-box-ultimate-new&styleid=$redirect_id" );
            endif;
        endif;
        return;
    }
    /**
     * Admin Settings
     * @return void
     */
    public function oxi_addons_user_permission( $data = '', $styleid = '', $itemid = '' ) {

        if ( ! current_user_can( 'manage_options' ) ) :
            return wp_die( 'You do not have permission.' );
        endif;
        $rawdata = json_decode( stripslashes( $data ), true );
        $value = sanitize_text_field( $rawdata['value'] );
        update_option( 'oxi_addons_user_permission', $value );
        echo '<span class="oxi-confirmation-success"></span>';
        return;
    }

    /**
     * Admin Settings
     * @return void
     */
    public function oxi_addons_font_awesome( $data = '', $styleid = '', $itemid = '' ) {

        if ( ! current_user_can( 'manage_options' ) ) :
            return wp_die( 'You do not have permission.' );
        endif;
        $rawdata = json_decode( stripslashes( $data ), true );
        $value = sanitize_text_field( $rawdata['value'] );
        update_option( 'oxi_addons_font_awesome', $value );
        echo '<span class="oxi-confirmation-success"></span>';
        return;
    }

    /**
     * Admin Settings
     * @return void
     */
    public function oxi_addons_google_font( $data = '', $styleid = '', $itemid = '' ) {

        if ( ! current_user_can( 'manage_options' ) ) :
            return wp_die( 'You do not have permission.' );
        endif;
        $rawdata = json_decode( stripslashes( $data ), true );
        $value = sanitize_text_field( $rawdata['value'] );
        update_option( 'oxi_addons_google_font', $value );
        echo '<span class="oxi-confirmation-success"></span>';
        return;
    }

    /**
     * Danger zone: delete all data when the plugin is deleted.
     *
     * Destructive, so administrators only, whatever role "Who can edit" allows.
     *
     * @since 3.1.0
     */
    public function oxi_flipbox_delete_data_on_uninstall( $data = '', $styleid = '', $itemid = '' ) {
        if ( ! current_user_can( 'manage_options' ) ) :
            echo '<span class="oxi-confirmation-failed"></span>';
            return;
        endif;
        $rawdata = json_decode( stripslashes( $data ), true );
        $value = ( is_array( $rawdata ) && isset( $rawdata['value'] ) && 'yes' === $rawdata['value'] ) ? 'yes' : 'no';
        update_option( Data_Cleaner::UNINSTALL_OPTION, $value );
        echo '<span class="oxi-confirmation-success"></span>';
        return;
    }

    /**
     * Danger zone: delete every flip box, item and setting right now.
     *
     * The typed confirmation is checked here too, not only in the browser.
     *
     * @since 3.1.0
     */
    public function oxi_flipbox_delete_all_data( $data = '', $styleid = '', $itemid = '' ) {
        if ( ! current_user_can( 'manage_options' ) ) :
            echo '<span class="oxi-confirmation-failed"></span>';
            return;
        endif;
        $rawdata = json_decode( stripslashes( $data ), true );
        if ( ! is_array( $rawdata ) || ! isset( $rawdata['confirm'] ) || 'DELETE' !== $rawdata['confirm'] ) :
            echo '<span class="oxi-confirmation-failed"></span>';
            return;
        endif;
        Data_Cleaner::delete_now();
        echo '<span class="oxi-confirmation-success"></span>';
        return;
    }

    public function check_user_permission() {
        $user_role = get_option( 'oxi_addons_user_permission' );
        $role_object = get_role( $user_role );
        $first_key = '';
        if ( isset( $role_object->capabilities ) && is_array( $role_object->capabilities ) ) {
            reset( $role_object->capabilities );
            $first_key = key( $role_object->capabilities );
        } else {
            $first_key = 'manage_options';
        }
        return $first_key;
    }

    public function active_data() {
        $user_permission = $this->check_user_permission();
        if ( ! current_user_can( $user_permission ) ) :
            return wp_die( 'You do not have permission.' );
        endif;

        global $wpdb;
        $this->wpdb = $wpdb;
        $this->parent_table = $this->wpdb->prefix . 'oxi_div_style';
        $this->child_table = $this->wpdb->prefix . 'oxi_div_list';
        $this->import_table = $this->wpdb->prefix . 'oxi_div_import';
    }

    public function shortcode_active( $data = '', $styleid = '', $itemid = '' ) {
        $user_permission = $this->check_user_permission();
        if ( ! current_user_can( $user_permission ) ) :
            return wp_die( 'You do not have permission.' );
        endif;
        parse_str( $data, $params );
        $styleid = (int) $params['oxiimportstyle'];
        if ( $styleid ) :
            $flip = 'flip';
            $this->wpdb->query( $this->wpdb->prepare( "INSERT INTO {$this->import_table} (type, name) VALUES (%s, %d)", [ $flip, $styleid ] ) );
            echo admin_url( 'admin.php?page=oxi-flip-box-ultimate-new#Style' . $styleid );
        else :
            echo 'Silence is Golden';
        endif;
        return;
    }

    public function shortcode_delete( $data = '', $styleid = '', $itemid = '' ) {
        $user_permission = $this->check_user_permission();
        if ( ! current_user_can( $user_permission ) ) :
            return wp_die( 'You do not have permission.' );
        endif;
        $styleid = (int) $styleid;
        // Flipbox's own rows only: the table is shared with other Oxilab plugins (3.1.3).
        if ( $styleid && $this->wpdb->query( $this->wpdb->prepare( "DELETE FROM {$this->parent_table} WHERE id = %d AND type = %s", $styleid, 'flip' ) ) ) : // phpcs:ignore WordPress.DB.PreparedSQL -- table names come from $wpdb->prefix, values go through prepare().
            $this->wpdb->query( $this->wpdb->prepare( "DELETE FROM {$this->child_table} WHERE styleid = %d", $styleid ) );
            echo 'done';
        else :
            echo 'Silence is Golden';
        endif;
        return;
    }

    public function shortcode_deactive( $data = '', $styleid = '', $itemid = '' ) {
        $user_permission = $this->check_user_permission();
        if ( ! current_user_can( $user_permission ) ) :
            return wp_die( 'You do not have permission.' );
        endif;
        parse_str( $data, $params );
        $styleid = (int) $params['oxideletestyle'];
        if ( $styleid ) :
            // Only Flipbox's own row: other rows in this table may share the same name.
            $this->wpdb->query( $this->wpdb->prepare( "DELETE FROM {$this->import_table} WHERE type = %s AND name = %d", 'flip', $styleid ) );
            echo 'done';
        else :
            echo 'Silence is Golden';
        endif;
        return;
    }

    public function get_shortcode_export( $data = '', $styleid = '', $itemid = '' ) {

        $user_permission = $this->check_user_permission();
        if ( ! current_user_can( $user_permission ) ) :
            return wp_die( 'You do not have permission.' );
        endif;

        $styleid = (int) $styleid;

        // Flipbox's own rows only (3.1.3).
        $st = $styleid ? $this->wpdb->get_row( $this->wpdb->prepare( "SELECT * FROM $this->parent_table WHERE id = %d AND type = %s", $styleid, 'flip' ), ARRAY_A ) : null; // phpcs:ignore WordPress.DB.PreparedSQL -- table names come from $wpdb->prefix, values go through prepare().
        if ( $st ) :
            $c = $this->wpdb->get_results( $this->wpdb->prepare( "SELECT * FROM $this->child_table WHERE styleid = %d ORDER by id ASC", $styleid ), ARRAY_A );
            $filename = 'flipbox-template-' . $styleid . '.json';
            $files = [
                'style' => $st,
                'child' => $c,
                'plugin' => 'flipbox',
            ];
            $finalfiles = json_encode( $files );
            $this->send_file_headers( $filename, strlen( $finalfiles ) );
            @ob_end_clean();
            flush();
            echo $finalfiles;
            die;
        else :
            return 'Silence is Golden';
        endif;
    }

    /**
     * Send file headers.
     *
     *
     * @param string $file_name File name.
     * @param int    $file_size File size.
     */
    private function send_file_headers( $file_name, $file_size ) {
        header( 'Content-Type: application/octet-stream' );
        header( 'Content-Disposition: attachment; filename=' . $file_name );
        header( 'Expires: 0' );
        header( 'Cache-Control: must-revalidate' );
        header( 'Pragma: public' );
        header( 'Content-Length: ' . $file_size );
    }

    public function post_json_import( $params ) {

        if ( ! current_user_can( 'manage_options' ) ) :
            return wp_die( 'You do not have permission.' );
        endif;

        if ( ! is_array( $params ) || ! isset( $params['style'] ) || ! is_array( $params['style'] ) || ! isset( $params['style']['type'] ) || 'flip' !== $params['style']['type'] ) {
            return new \WP_Error( 'file_error', 'Invalid Content In File' );
        }
        // The template name becomes a class name: the plugin's own "styleN" names only (3.1.3).
        $template = \OXI_FLIP_BOX_PLUGINS\Page\Public_Render::template( isset( $params['style']['style_name'] ) ? $params['style']['style_name'] : '' );
        if ( '' === $template ) {
            return new \WP_Error( 'file_error', 'Invalid Content In File' );
        }
        $this->active_data();

        $style = $params['style'];
        $style['style_name'] = strtolower( $template );
        $child = isset( $params['child'] ) && is_array( $params['child'] ) ? $params['child'] : [];
        $this->wpdb->query( $this->wpdb->prepare( "INSERT INTO {$this->parent_table} (name, type, style_name, css) VALUES ( %s, %s, %s, %s)", [ isset( $style['name'] ) ? sanitize_text_field( (string) $style['name'] ) : '', 'flip', $style['style_name'], isset( $style['css'] ) ? (string) $style['css'] : '' ] ) ); // phpcs:ignore WordPress.DB.PreparedSQL -- table names come from $wpdb->prefix, values go through prepare().
        $redirect_id = $this->wpdb->insert_id;
        if ( $redirect_id > 0 ) :
            foreach ( $child as $value ) {
                if ( ! is_array( $value ) ) {
                    continue;
                }
                $this->wpdb->query( $this->wpdb->prepare( "INSERT INTO {$this->child_table} (styleid, type, files, css) VALUES (%d, %s, %s, %s)", [ $redirect_id, 'flip', isset( $value['files'] ) ? (string) $value['files'] : '', isset( $value['css'] ) ? (string) $value['css'] : '' ] ) ); // phpcs:ignore WordPress.DB.PreparedSQL -- table names come from $wpdb->prefix, values go through prepare().
            }
        endif;
        $check_import = $this->wpdb->get_row( $this->wpdb->prepare( "SELECT * FROM  $this->import_table WHERE type = %s AND name = %s", 'flip', str_replace( 'style', '', $style['style_name'] ) ), ARRAY_A );
        if ( ! is_array( $check_import ) ) :
            $this->wpdb->query( $this->wpdb->prepare( "INSERT INTO {$this->import_table} (type, name) VALUES ( %s, %s)", [ 'flip', str_replace( 'style', '', $style['style_name'] ) ] ) );
        endif;
        return admin_url( "admin.php?page=oxi-flip-box-ultimate-new&styleid=$redirect_id" );
    }

    /**
     * Constructor of plugin class
     *
     * @since 3.1.0
     */
    public function __construct( $type = '', $data = '', $styleid = '', $itemid = '' ) {
        if ( ! empty( $type ) && ! empty( $data ) ) :
            $user_permission = $this->check_user_permission();
            if ( ! current_user_can( $user_permission ) ) :
                return wp_die( 'You do not have permission.' );
            endif;

            global $wpdb;
            $this->wpdb = $wpdb;
            $this->parent_table = $this->wpdb->prefix . 'oxi_div_style';
            $this->child_table = $this->wpdb->prefix . 'oxi_div_list';
            $this->import_table = $this->wpdb->prefix . 'oxi_div_import';
            if ( in_array( $type, self::ACTIONS, true ) ) :
                $this->$type( $data, $styleid, $itemid );
            endif;
        endif;
    }

    public function array_replace( $arr = [], $search = '', $replace = '' ) {
        array_walk(
            $arr, function ( &$v ) use ( $search, $replace ) {
				$v = str_replace( $search, $replace, $v );
			}
        );
        return $arr;
    }

    public function allowed_html( $rawdata ) {
        $allowed_tags = [
            'a' => [
                'class' => [],
                'href' => [],
                'rel' => [],
                'title' => [],
            ],
            'abbr' => [
                'title' => [],
            ],
            'b' => [],
            'br' => [],
            'blockquote' => [
                'cite' => [],
            ],
            'cite' => [
                'title' => [],
            ],
            'code' => [],
            'del' => [
                'datetime' => [],
                'title' => [],
            ],
            'dd' => [],
            'div' => [
                'class' => [],
                'title' => [],
                'style' => [],
                'id' => [],
            ],
            'table' => [
                'class' => [],
                'id' => [],
                'style' => [],
            ],
            'button' => [
                'class' => [],
                'type' => [],
                'value' => [],
            ],
            'thead' => [],
            'tbody' => [],
            'tr' => [],
            'td' => [],
            'dt' => [],
            'em' => [],
            'h1' => [],
            'h2' => [],
            'h3' => [],
            'h4' => [],
            'h5' => [],
            'h6' => [],
            'i' => [
                'class' => [],
            ],
            'img' => [
                'alt' => [],
                'class' => [],
                'height' => [],
                'src' => [],
                'width' => [],
            ],
            'li' => [
                'class' => [],
            ],
            'ol' => [
                'class' => [],
            ],
            'p' => [
                'class' => [],
            ],
            'q' => [
                'cite' => [],
                'title' => [],
            ],
            'span' => [
                'class' => [],
                'title' => [],
                'style' => [],
            ],
            'strike' => [],
            'strong' => [],
            'ul' => [
                'class' => [],
            ],
        ];
        if ( is_array( $rawdata ) ) :
            return $rawdata = array_map( [ $this, 'allowed_html' ], $rawdata );
        else :
            return wp_kses( $rawdata, $allowed_tags );
        endif;
    }
}
