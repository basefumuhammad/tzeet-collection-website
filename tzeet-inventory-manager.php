<?php
/**
 * Plugin Name: TZEET Inventory Manager
 * Description: Custom inventory management system for TZEET COLLECTION.
 * Version: 1.0.0
 * Author: Basefu Muhammad
 */

if (!defined('ABSPATH')) {
    exit;
}

function tzeet_inventory_activate() {
    global $wpdb;

    $categories = $wpdb->prefix . 'tzeet_inventory_categories';
    $products = $wpdb->prefix . 'tzeet_inventory_products';

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $charset = $wpdb->get_charset_collate();

    $sql1 = "CREATE TABLE $categories (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY name (name)
    ) $charset;";

    $sql2 = "CREATE TABLE $products (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        category_id BIGINT UNSIGNED NOT NULL,
        product_name VARCHAR(150) NOT NULL,
        size VARCHAR(30) DEFAULT '',
        price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        quantity INT NOT NULL DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY category_id (category_id)
    ) $charset;";

    dbDelta($sql1);
    dbDelta($sql2);

    $default_categories = array(
        'T-shirts',
        'Sneakers',
        'Hats',
        'Shirts',
        'Crop Tops'
    );

    foreach ($default_categories as $name) {
        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM $categories WHERE name = %s",
                $name
            )
        );

        if (!$exists) {
            $wpdb->insert($categories, array('name' => $name));
        }
    }
}

register_activation_hook(__FILE__, 'tzeet_inventory_activate');

function tzeet_inventory_menu() {
    add_menu_page(
        'TZEET Inventory',
        'TZEET Inventory',
        'manage_options',
        'tzeet-inventory',
        'tzeet_inventory_page',
        'dashicons-products',
        26
    );
}

add_action('admin_menu', 'tzeet_inventory_menu');

function tzeet_inventory_page() {
    if (!current_user_can('manage_options')) {
        wp_die('You are not authorized to access this page.');
    }

    global $wpdb;

    $categories = $wpdb->prefix . 'tzeet_inventory_categories';
    $products = $wpdb->prefix . 'tzeet_inventory_products';

    $edit_product = null;

    if (isset($_GET['edit'])) {
        $edit_id = absint($_GET['edit']);

        if ($edit_id > 0) {
            $edit_product = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT * FROM $products WHERE id = %d",
                    $edit_id
                )
            );
        }
    }

    $category_list = $wpdb->get_results(
        "SELECT id, name FROM $categories ORDER BY name ASC"
    );

    $inventory = $wpdb->get_results(
        "SELECT p.id, p.product_name, p.size, p.price,
                p.quantity, c.name AS category_name
         FROM $products AS p
         INNER JOIN $categories AS c
         ON p.category_id = c.id
         ORDER BY p.id DESC"
    );
    ?>

    <div class="wrap">
        <h1>TZEET COLLECTION - Inventory Manager</h1>

        <?php if (isset($_GET['message'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><?php echo esc_html(sanitize_text_field(wp_unslash($_GET['message']))); ?></p>
            </div>
        <?php endif; ?>

        <h2><?php echo $edit_product ? 'Update Product' : 'Add New Product'; ?></h2>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('tzeet_save_product', 'tzeet_nonce'); ?>

            <input type="hidden" name="action" value="tzeet_save_product">
            <input type="hidden" name="product_id"
                   value="<?php echo esc_attr($edit_product->id ?? 0); ?>">

            <table class="form-table">
                <tr>
                    <th><label for="product_name">Product Name</label></th>
                    <td>
                        <input type="text" id="product_name" name="product_name"
                               class="regular-text" required
                               value="<?php echo esc_attr($edit_product->product_name ?? ''); ?>">
                    </td>
                </tr>

                <tr>
                    <th><label for="category_id">Category</label></th>
                    <td>
                        <select name="category_id" id="category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($category_list as $category) : ?>
                                <option value="<?php echo esc_attr($category->id); ?>"
                                    <?php selected($edit_product->category_id ?? 0, $category->id); ?>>
                                    <?php echo esc_html($category->name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>

                <tr>
                    <th><label for="size">Size</label></th>
                    <td>
                        <input type="text" id="size" name="size"
                               value="<?php echo esc_attr($edit_product->size ?? ''); ?>">
                    </td>
                </tr>

                <tr>
                    <th><label for="price">Price (UGX)</label></th>
                    <td>
                        <input type="number" id="price" name="price"
                               min="0" step="0.01" required
                               value="<?php echo esc_attr($edit_product->price ?? ''); ?>">
                    </td>
                </tr>

                <tr>
                    <th><label for="quantity">Stock Quantity</label></th>
                    <td>
                        <input type="number" id="quantity" name="quantity"
                               min="0" step="1" required
                               value="<?php echo esc_attr($edit_product->quantity ?? '0'); ?>">
                    </td>
                </tr>
            </table>

            <?php
            submit_button($edit_product ? 'Update Product' : 'Add Product');
            ?>

            <?php if ($edit_product) : ?>
                <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=tzeet-inventory')); ?>">
                    Cancel
                </a>
            <?php endif; ?>
        </form>

        <hr>

        <h2>Available Inventory</h2>

        <table class="widefat striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Size</th>
                    <th>Price (UGX)</th>
                    <th>Quantity</th>
                    <th>Stock Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($inventory) : ?>
                    <?php foreach ($inventory as $item) : ?>
                        <tr>
                            <td><?php echo esc_html($item->id); ?></td>
                            <td><?php echo esc_html($item->product_name); ?></td>
                            <td><?php echo esc_html($item->category_name); ?></td>
                            <td><?php echo esc_html($item->size); ?></td>
                            <td><?php echo esc_html(number_format((float) $item->price, 2)); ?></td>
                            <td><?php echo esc_html($item->quantity); ?></td>
                            <td>
                                <?php
                                if ($item->quantity == 0) {
                                    echo 'Out of Stock';
                                } elseif ($item->quantity <= 5) {
                                    echo 'Low Stock';
                                } else {
                                    echo 'In Stock';
                                }
                                ?>
                            </td>
                            <td>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=tzeet-inventory&edit=' . absint($item->id))); ?>">
                                    Edit
                                </a>

                                |

                                <form method="post"
                                      action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                                      style="display:inline;">
                                    <?php wp_nonce_field('tzeet_delete_product', 'tzeet_delete_nonce'); ?>
                                    <input type="hidden" name="action" value="tzeet_delete_product">
                                    <input type="hidden" name="product_id"
                                           value="<?php echo esc_attr($item->id); ?>">
                                    <button type="submit"
                                            onclick="return confirm('Are you sure you want to delete this product?');"
                                            style="color:red; border:0; background:none; cursor:pointer;">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="8">No inventory products have been added yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php
}

function tzeet_save_product() {
    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized access.');
    }

    check_admin_referer('tzeet_save_product', 'tzeet_nonce');

    global $wpdb;

    $products = $wpdb->prefix . 'tzeet_inventory_products';
    $categories = $wpdb->prefix . 'tzeet_inventory_categories';

    $name = sanitize_text_field(wp_unslash($_POST['product_name'] ?? ''));
    $category_id = absint($_POST['category_id'] ?? 0);
    $size = sanitize_text_field(wp_unslash($_POST['size'] ?? ''));
    $price_input = wp_unslash($_POST['price'] ?? '');
    $quantity_input = wp_unslash($_POST['quantity'] ?? '');
    $product_id = absint($_POST['product_id'] ?? 0);

    if (
        $name === '' ||
        !is_numeric($price_input) ||
        !is_numeric($quantity_input) ||
        (float) $price_input < 0 ||
        (float) $quantity_input < 0 ||
        floor((float) $quantity_input) != (float) $quantity_input
    ) {
        wp_die('Please enter valid product details.');
    }

    $category_exists = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT id FROM $categories WHERE id = %d",
            $category_id
        )
    );

    if (!$category_exists) {
        wp_die('Please select a valid product category.');
    }

    $data = array(
        'product_name' => $name,
        'category_id' => $category_id,
        'size' => $size,
        'price' => number_format((float) $price_input, 2, '.', ''),
        'quantity' => (int) $quantity_input
    );

    if ($product_id > 0) {
        $result = $wpdb->update(
            $products,
            $data,
            array('id' => $product_id),
            array('%s', '%d', '%s', '%s', '%d'),
            array('%d')
        );
        $message = 'Product updated successfully.';
    } else {
        $result = $wpdb->insert(
            $products,
            $data,
            array('%s', '%d', '%s', '%s', '%d')
        );
        $message = 'Product added successfully.';
    }

    if ($result === false) {
        wp_die('Database operation failed. Please try again.');
    }

    wp_safe_redirect(
        add_query_arg(
            array(
                'page' => 'tzeet-inventory',
                'message' => $message
            ),
            admin_url('admin.php')
        )
    );
    exit;
}

add_action('admin_post_tzeet_save_product', 'tzeet_save_product');

function tzeet_delete_product() {
    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized access.');
    }

    check_admin_referer('tzeet_delete_product', 'tzeet_delete_nonce');

    global $wpdb;

    $products = $wpdb->prefix . 'tzeet_inventory_products';
    $product_id = absint($_POST['product_id'] ?? 0);

    if ($product_id > 0) {
        $wpdb->delete(
            $products,
            array('id' => $product_id),
            array('%d')
        );
    }

    wp_safe_redirect(
        admin_url('admin.php?page=tzeet-inventory&message=Product+deleted+successfully')
    );
    exit;
}

add_action('admin_post_tzeet_delete_product', 'tzeet_delete_product');