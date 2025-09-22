// jQuery(document).ready(function($) {
   
//     $('#delivery_type_autoship').on('click', function() {
//         $('#autoship_interval').show();
//     });

//     $('#delivery_type_one_time').on('click', function() {
//         $('#autoship_interval').hide();
//     });

//     // Initially hide the dropdown if "one time" is selected by default
//     if ($('#delivery_type_one_time').is(':checked')) {
//         $('#autoship_interval').hide();
//     }
// });


jQuery(document).ready(function($) {
    function toggleAutoshipFields() {
        if ($('#delivery_type_autoship').is(':checked')) {
            $('#autoship_interval').show();
            $('#mukunda_price_display').show();
        } else {
            $('#autoship_interval').hide();
            $('#mukunda_price_display').hide();
        }
    }

    toggleAutoshipFields();

    $('#delivery_type_one_time, #delivery_type_autoship').change(function() {
        toggleAutoshipFields();
    });
});



jQuery(document).ready(function($) {
    function toggleAutoshipInterval() {
        if ($('#delivery_type').val() === 'autoship') {
            $('#autoship_interval_field').show();
        } else {
            $('#autoship_interval_field').hide();
        }
    }

    // Initial check
    toggleAutoshipInterval();

    // On change event
    $('#delivery_type').change(function() {
        toggleAutoshipInterval();
    });
});



