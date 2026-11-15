/* On the target page: moves the Pie Calendar view to the date passed in ?event_date=YYYY-MM-DD. */
( function () {
	var match = /[?&]event_date=(\d{4}-\d{2}-\d{2})(?:&|#|$)/.exec( window.location.search );
	if ( ! match ) {
		return;
	}
	var tries = 0;
	var timer = setInterval( function () {
		tries++;
		if ( window.calendar && typeof window.calendar.gotoDate === 'function' ) {
			clearInterval( timer );
			window.calendar.gotoDate( match[ 1 ] );
		} else if ( tries > 50 ) {
			clearInterval( timer );
		}
	}, 100 );
} )();
