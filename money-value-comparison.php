<?php
/**
 * Plugin Name: Money Value Comparator
 * Description: Compare the value of past money to today's using gold price or USD rate.
 * Version: 1.0
 * Author: Aamir
 */

// Register the shortcode
add_shortcode('money_value_compare', 'mvc_render_comparison_form');

function mvc_render_comparison_form() {
    ob_start();
    ?>
    <form method="post">
        <p>
            <label>Enter Year: <input type="text" name="mvc_year" required></label>
        </p>
        <p>
<label>Enter Amount (e.g., Re. 1): <input type="text" name="mvc_amount" required></label>
        </p>
        <p>
            <label>Comparison Method:
                <select name="mvc_method">
                    <option value="usd">USD Exchange Rate</option>
                    <option value="gold">Gold Price</option>
                </select>
            </label>
        </p>
        <p><input type="submit" name="mvc_submit" value="Compare"></p>
    </form>
    <?php

    if (isset($_POST['mvc_submit'])) {
        $year = intval($_POST['mvc_year']);
        $amount = floatval($_POST['mvc_amount']);
        $method = sanitize_text_field($_POST['mvc_method']);

        echo '<div><strong>Result:</strong><br>';
        echo mvc_calculate_value($year, $amount, $method);
        echo '</div>';
    }

    return ob_get_clean();
}
 
function mvc_calculate_value($year, $amount, $method) {
    $gold_prices = get_option('mvc_gold_prices', []);
    $usd_rates = get_option('mvc_usd_rates', []);

    // If data is a JSON string, decode it
    if (is_string($gold_prices)) {
        $gold_prices = json_decode($gold_prices, true) ?: [];
    }
    if (is_string($usd_rates)) {
        $usd_rates = json_decode($usd_rates, true) ?: [];
    }

    $current_year = 2025;

    if ($method === 'gold') {
        if (!isset($gold_prices[$year]) || !isset($gold_prices[$current_year])) {
            return 'Gold price data not available for selected year.';
        }
        $past_gold_price = $gold_prices[$year];
        $current_gold_price = $gold_prices[$current_year];

        $grams = ($amount / $past_gold_price) * 10;
        $value_today = ($grams / 10) * $current_gold_price;

        return "Re. $amount in $year is approximately worth <strong>Rs. " . number_format($value_today, 2) . "</strong> in $current_year based on gold prices.";

    } elseif ($method === 'usd') {
        if (!isset($usd_rates[$year]) || !isset($usd_rates[$current_year])) {
            return 'USD rate data not available for selected year.';
        }
        $past_usd = $usd_rates[$year];
        $current_usd = $usd_rates[$current_year];

        $usd_equiv = $amount / $past_usd;
        $value_today = $usd_equiv * $current_usd;

        return "Re. $amount in $year is approximately worth <strong>Rs. " . number_format($value_today, 2) . "</strong> in $current_year based on USD exchange rate.";
    }

    return 'Invalid method selected.';
}

add_action('admin_menu', 'mvc_add_admin_menu');
add_action('admin_init', 'mvc_settings_init');

function mvc_add_admin_menu() {
    add_menu_page(
        'Money Value Comparator',
        'Money Comparator',
        'manage_options',
        'money_value_comparator',
        'money_value_comparator_settings_page'
    );
}

function mvc_settings_init() {
    register_setting('mvc_settings', 'mvc_gold_prices');
    register_setting('mvc_settings', 'mvc_usd_rates');

    add_settings_section(
        'mvc_section_prices',
        __('Gold and USD Rate Settings', 'mvc'),
        null,
        'money_value_comparator'
    );

    add_settings_field(
        'mvc_gold_prices',
        __('Gold Prices (Year => Price)', 'mvc'),
        'mvc_gold_prices_render',
        'money_value_comparator',
        'mvc_section_prices'
    );

    add_settings_field(
        'mvc_usd_rates',
        __('USD Rates (Year => Rate)', 'mvc'),
        'mvc_usd_rates_render',
        'money_value_comparator',
        'mvc_section_prices'
    );
}

function mvc_gold_prices_render() {
    $value = get_option('mvc_gold_prices', []);
    echo '<textarea name="mvc_gold_prices" rows="8" cols="50">' . esc_textarea(json_encode($value, JSON_PRETTY_PRINT)) . '</textarea>';
}

function mvc_usd_rates_render() {
    $value = get_option('mvc_usd_rates', []);
    echo '<textarea name="mvc_usd_rates" rows="8" cols="50">' . esc_textarea(json_encode($value, JSON_PRETTY_PRINT)) . '</textarea>';
}

function money_value_comparator_settings_page() {
    ?>
    <div class="wrap">
        <h1>Money Value Comparator Settings</h1>
        <form action="options.php" method="post">
            <?php
            settings_fields('mvc_settings');
            do_settings_sections('money_value_comparator');
            submit_button();
            ?>
        </form>
        <hr>
        <?php mvc_render_data_table(); ?>
    </div>
    <?php
}

 
function mvc_render_data_table() {
    $gold = get_option('mvc_gold_prices', []);
    $usd = get_option('mvc_usd_rates', []);

    // Decode if stored as JSON string
    if (is_string($gold)) {
        $gold = json_decode($gold, true) ?: [];
    }
    if (is_string($usd)) {
        $usd = json_decode($usd, true) ?: [];
    }

    // Get all years from both arrays
    $years = array_unique(array_merge(array_keys($gold), array_keys($usd)));
    sort($years);

    if (empty($years)) {
        echo 'No gold or USD rate data available.';
        return;
    }

    echo '<h2>Gold and USD Prices Table</h2>';
    echo '<table class="widefat fixed striped">
        <thead><tr><th>#</th><th>Year</th><th>24K Gold Price (PKR/10g)</th><th>USD Rate (PKR)</th></tr></thead><tbody>';

    $i = 0;
    foreach ($years as $year) {
        $i++;
        $gold_val = isset($gold[$year]) ? number_format($gold[$year]) : '—';
        $usd_val = isset($usd[$year]) ? number_format($usd[$year], 2) : '—';
        echo "<tr><td>$i</td><td>$year</td><td>$gold_val</td><td>$usd_val</td></tr>";
    }

    echo '</tbody></table>';
}
