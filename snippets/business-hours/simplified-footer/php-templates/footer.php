<?php
    /**
     * Load the Yakima business hours template if it exists.
     * 
     * Please change the path below if you move the Yakima business hours template to a different location.
     * Or you can create a new template for your business hours and update the path accordingly.
     */
    $yakima_business_hours_template = __DIR__ . '/footer-widgets/business-hours/yakima.php';

    if (is_readable($yakima_business_hours_template)) {
        require $yakima_business_hours_template;
    }
?>