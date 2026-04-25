var show_error_alert = function( message ){
	
	$.confirm({
		title		: 'Encountered an Error!',
		content		: (message ? message : ""),
		type		: 'red',
		typeAnimated: true,
		autoClose	: 'close|500',
		scrollToPreviousElement : false,
		buttons	: {
			close : function(){
			}
		}
	});
	
}

var show_success_alert = function( message ){
	
	$.confirm({
		title		: false,
		content		: (message ? message : ""),
		type		: 'green',
		typeAnimated: true,
		autoClose	: 'close|500',
		scrollToPreviousElement : false,
		buttons	: {
			close : function(){
			}
		}
	});
	
}

function showAjaxError(title, message) {
    $.alert({
        title	: title || 'Error',
        content	: message || 'Something went wrong. Please try again.',
        type	: 'red',
		autoClose	: 'ok|500',
        buttons: {
            ok: {
                text: 'OK',
                btnClass: 'btn-danger'
            }
        }
    });
}