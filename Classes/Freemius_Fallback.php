<?php

namespace OXI_FLIP_BOX_PLUGINS\Classes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Stand-in for the Freemius SDK object when the SDK could not be loaded.
 *
 * Why: the SDK comes in through Composer's "files" autoload, and Composer
 * skips a file whose id another plugin's autoloader registered first (the
 * id is the same in every plugin that installs freemius/wordpress-sdk).
 * Usually that other copy defines the SDK functions, but when it does not
 * (a prefixed or stripped copy, or an unrelated class named Freemius),
 * activation died with "Call to undefined function fs_dynamic_init()"
 * (customer report, 2026-12-08). index.php first tries to load the SDK's
 * start.php itself; only when the SDK still is not there does wpkin_fb_v()
 * return this object instead, so the plugin loads and flip boxes keep
 * working.
 *
 * Every method answers "no": the licence checks return false, so the site
 * runs as a free site (the legacy licence option is checked by the plugin
 * itself, not here); hook registrations are ignored; getters return nothing.
 * It can never unlock Pro, and nothing the SDK would normally do (account,
 * licence activation, opt in, affiliation) is available while it is in use.
 * An administrator sees why on the Plugins screen.
 *
 * @since 3.1.3
 */
final class Freemius_Fallback {

    public function __construct() {
        add_action( 'admin_notices', [ $this, 'notice' ] );
    }

    /**
     * True only on this object; the real SDK has no such method, so callers
     * can tell the two apart without instanceof.
     *
     * @return bool
     */
    public function is_fallback() {
        return true;
    }

    /**
     * Licence and plan checks the plugin calls: always "no".
     */
    public function can_use_premium_code() {
        return false;
    }

    public function is_trial() {
        return false;
    }

    public function is_paying() {
        return false;
    }

    public function is_registered() {
        return false;
    }

    public function is_user_admin() {
        return false;
    }

    public function _get_license() { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore -- the SDK's method name, called by Settings::license_state().
        return null;
    }

    public function get_plan_title() {
        return '';
    }

    public function get_unique_affix() {
        return '';
    }

    public function get_account_url() {
        return '';
    }

    public function get_affiliate() {
        return null;
    }

    public function get_affiliate_terms() {
        return null;
    }

    /**
     * Hook registrations on the SDK: nothing to hook into.
     *
     * @param mixed ...$args Ignored.
     */
    public function add_action( ...$args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- same signature as the SDK, nothing to do.
    }

    public function add_filter( ...$args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- same signature as the SDK, nothing to do.
    }

    public function _add_license_activation_dialog_box() { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore -- the SDK's method name, used as an admin_footer callback.
    }

    /**
     * Any other SDK method: "no", never a fatal error.
     *
     * @param string $name Method name.
     * @param array  $args Arguments.
     * @return false
     */
    public function __call( $name, $args ) {
        return false;
    }

    /**
     * Any SDK property: nothing.
     *
     * @param string $name Property name.
     * @return null
     */
    public function __get( $name ) {
        return null;
    }

    /**
     * Tell the administrator, on the Plugins screen only, why the account
     * and licence screens are missing. The plugin's own pages hide every
     * notice, and the other screens are not the place for it.
     *
     * @since 3.1.3
     */
    public function notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || 'plugins' !== $screen->id ) {
            return;
        }
        ?>
        <div class="notice notice-warning">
            <p>
                <strong><?php esc_html_e( 'Flipbox', 'oxi-flip-box-plugin' ); ?>:</strong>
                <?php esc_html_e( 'another plugin on this site loaded an incompatible copy of the Freemius library first, so Flipbox could not start its own. Flip boxes keep working, but the Account, Affiliate Program and license activation screens are unavailable. Deactivate your other plugins one at a time to find the one that conflicts.', 'oxi-flip-box-plugin' ); ?>
            </p>
        </div>
        <?php
    }
}
