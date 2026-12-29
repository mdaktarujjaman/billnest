<?php
namespace BillNest\Admin;

use BillNest\DB\CustomerRepository;
use BillNest\Services\SettingsService;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CustomersPage extends AdminPage {

    private string $error  = '';
    private ?object $posted = null;

    public function get_slug(): string {
        return 'billnest-customers';
    }

    public function get_title(): string {
        return __( 'Customers', 'billnest' );
    }

    public function render(): void {
        if ( ! current_user_can( $this->get_capability() ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'billnest' ) );
        }

        $this->handle_delete();
        $this->handle_form_submission();

        $repository = new CustomerRepository();
        $customers  = $repository->get_all();
        $settings   = new SettingsService();
        $can_delete = current_user_can( self::ADMIN_CAPABILITY );

        $editing_customer = null;
        if ( ( $_GET['action'] ?? '' ) === 'edit' && ! empty( $_GET['id'] ) ) {
            $editing_customer = $repository->get_by_id( absint( $_GET['id'] ) );
        }

        if ( $this->posted !== null ) {
            $form_values = $this->posted;
            $is_editing  = (int) ( $this->posted->id ?? 0 ) > 0;
        } else {
            $form_values = $editing_customer;
            $is_editing  = $editing_customer !== null;
        }

        echo '<div class="wrap">';
        echo '<h1>' . esc_html( $this->get_title() ) . '</h1>';

        $this->render_notices();

        $this->render_form( $form_values, $is_editing );

        if ( empty( $customers ) ) {
            echo '<p>' . esc_html__( 'No customers yet.', 'billnest' ) . '</p>';
            echo '</div>';
            return;
        }

        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr>';
        echo '<th>' . esc_html__( 'Name', 'billnest' ) . '</th>';
        echo '<th>' . esc_html__( 'Phone', 'billnest' ) . '</th>';
        echo '<th>' . esc_html__( 'Email', 'billnest' ) . '</th>';
        echo '<th>' . esc_html__( 'Current Due', 'billnest' ) . '</th>';
        echo '<th>' . esc_html__( 'Action', 'billnest' ) . '</th>';
        echo '</tr></thead><tbody>';

        foreach ( $customers as $customer ) {
            $edit_url = admin_url( 'admin.php?page=' . $this->get_slug() . '&action=edit&id=' . $customer->id );
            $due      = (float) $customer->current_due;
            $due_style = $due > 0.004 ? 'color:#b32d2e;font-weight:600;' : '';

            echo '<tr>';
            echo '<td>' . esc_html( $customer->name ) . '</td>';
            echo '<td>' . esc_html( (string) $customer->phone ) . '</td>';
            echo '<td>' . esc_html( (string) $customer->email ) . '</td>';
            echo '<td style="' . esc_attr( $due_style ) . '">' . esc_html( $settings->format_amount( $due ) ) . '</td>';
            echo '<td>';
            echo '<a href="' . esc_url( $edit_url ) . '">' . esc_html__( 'Edit', 'billnest' ) . '</a>';

            if ( $can_delete ) {
                $delete_url = wp_nonce_url(
                    admin_url( 'admin.php?page=' . $this->get_slug() . '&action=delete&id=' . $customer->id ),
                    'billnest_delete_customer_' . $customer->id
                );

                echo ' | <a href="' . esc_url( $delete_url ) . '" onclick="return confirm(\'' . esc_js( __( 'Delete this customer?', 'billnest' ) ) . '\');">' . esc_html__( 'Delete', 'billnest' ) . '</a>';
            }

            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '</div>';
    }

    private function render_notices(): void {
        if ( $this->error !== '' ) {
            echo '<div class="notice notice-error"><p>' . esc_html( $this->error ) . '</p></div>';
            return;
        }

        $notice = sanitize_key( wp_unslash( $_GET['notice'] ?? '' ) );

        $messages = [
            'saved'        => [ 'success', __( 'Customer saved.', 'billnest' ) ],
            'deleted'      => [ 'success', __( 'Customer deleted.', 'billnest' ) ],
            'has_due'      => [ 'error', __( 'Collect the due from this customer before deleting.', 'billnest' ) ],
            'delete_failed' => [ 'error', __( 'The customer could not be deleted. Please check the debug log.', 'billnest' ) ],
        ];

        if ( isset( $messages[ $notice ] ) ) {
            echo '<div class="notice notice-' . esc_attr( $messages[ $notice ][0] ) . ' is-dismissible"><p>' . esc_html( $messages[ $notice ][1] ) . '</p></div>';
        }
    }

    private function redirect_with( string $notice ): void {
        wp_safe_redirect( admin_url( 'admin.php?page=' . $this->get_slug() . '&notice=' . $notice ) );
        exit;
    }

    private function handle_delete(): void {
        if ( ( $_GET['action'] ?? '' ) !== 'delete' || empty( $_GET['id'] ) ) {
            return;
        }

        if ( ! current_user_can( self::ADMIN_CAPABILITY ) ) {
            wp_die( esc_html__( 'You do not have permission to delete customers.', 'billnest' ) );
        }

        $id = absint( $_GET['id'] );

        check_admin_referer( 'billnest_delete_customer_' . $id );

        $repository = new CustomerRepository();
        $customer   = $repository->get_by_id( $id );

        if ( $customer && abs( (float) $customer->current_due ) > 0.004 ) {
            $this->redirect_with( 'has_due' );
        }

        try {
            $repository->delete( $id );
        } catch ( \Throwable $e ) {
            error_log( 'BillNest customer delete failed: ' . $e->getMessage() );
            $this->redirect_with( 'delete_failed' );
        }

        $this->redirect_with( 'deleted' );
    }

    private function handle_form_submission(): void {
        if ( ! isset( $_POST['billnest_customer_nonce'] ) ) {
            return;
        }

        $nonce = sanitize_text_field( wp_unslash( $_POST['billnest_customer_nonce'] ) );

        if ( ! wp_verify_nonce( $nonce, 'billnest_save_customer' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'billnest' ) );
        }

        $customer_id = absint( $_POST['customer_id'] ?? 0 );

        $data = [
            'name'            => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
            'phone'           => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
            'email'           => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
            'address'         => sanitize_textarea_field( wp_unslash( $_POST['address'] ?? '' ) ),
            'opening_balance' => current_user_can( self::ADMIN_CAPABILITY )
                ? floatval( wp_unslash( $_POST['opening_balance'] ?? 0 ) )
                : 0.0,
        ];

        if ( $data['name'] === '' ) {
            $this->error  = __( 'Enter the customer name.', 'billnest' );
            $this->posted = (object) array_merge( $data, [ 'id' => $customer_id ] );
            return;
        }

        $repository = new CustomerRepository();

        try {
            if ( $customer_id > 0 ) {
                unset( $data['opening_balance'] );
                $repository->update( $customer_id, $data );
            } else {
                $repository->create( $data );
            }
        } catch ( \Throwable $e ) {
            error_log( 'BillNest customer save failed: ' . $e->getMessage() );
            $this->error  = __( 'The customer could not be saved. Please check the debug log.', 'billnest' );
            $this->posted = (object) array_merge( $data, [ 'id' => $customer_id ] );
            return;
        }

        $this->redirect_with( 'saved' );
    }

    private function render_form( ?object $values, bool $is_editing ): void {
        echo '<h2>' . ( $is_editing ? esc_html__( 'Edit Customer', 'billnest' ) : esc_html__( 'Add Customer', 'billnest' ) ) . '</h2>';

        echo '<form method="post">';
        wp_nonce_field( 'billnest_save_customer', 'billnest_customer_nonce' );

        if ( $is_editing ) {
            echo '<input type="hidden" name="customer_id" value="' . esc_attr( (string) ( $values->id ?? 0 ) ) . '">';
        }

        echo '<table class="form-table">';
        echo '<tr><th><label for="name">' . esc_html__( 'Name', 'billnest' ) . '</label></th>';
        echo '<td><input type="text" name="name" id="name" value="' . esc_attr( (string) ( $values->name ?? '' ) ) . '" required></td></tr>';

        echo '<tr><th><label for="phone">' . esc_html__( 'Phone', 'billnest' ) . '</label></th>';
        echo '<td><input type="text" name="phone" id="phone" value="' . esc_attr( (string) ( $values->phone ?? '' ) ) . '"></td></tr>';

        echo '<tr><th><label for="email">' . esc_html__( 'Email', 'billnest' ) . '</label></th>';
        echo '<td><input type="email" name="email" id="email" value="' . esc_attr( (string) ( $values->email ?? '' ) ) . '"></td></tr>';

        echo '<tr><th><label for="address">' . esc_html__( 'Address', 'billnest' ) . '</label></th>';
        echo '<td><textarea name="address" id="address" rows="3" cols="40">' . esc_textarea( (string) ( $values->address ?? '' ) ) . '</textarea></td></tr>';

        if ( ! $is_editing && current_user_can( self::ADMIN_CAPABILITY ) ) {
            $opening = $this->posted !== null ? (string) ( $this->posted->opening_balance ?? 0 ) : '0';

            echo '<tr><th><label for="opening_balance">' . esc_html__( 'Opening Balance', 'billnest' ) . '</label></th>';
            echo '<td><input type="number" step="0.01" name="opening_balance" id="opening_balance" value="' . esc_attr( $opening ) . '"></td></tr>';
        }

        echo '</table>';

        submit_button( $is_editing ? __( 'Update Customer', 'billnest' ) : __( 'Add Customer', 'billnest' ) );
        echo '</form>';
    }
}