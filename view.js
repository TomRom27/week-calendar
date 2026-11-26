/*
 * Marks today's cell and shows today's event list on the client,
 * so both stay correct with full-page caching.
 */
( function () {
	function pad( n ) {
		return n < 10 ? '0' + n : '' + n;
	}
	var now = new Date();
	var today = now.getFullYear() + '-' + pad( now.getMonth() + 1 ) + '-' + pad( now.getDate() );
	var days = document.querySelectorAll( '.wkcal__day' );
	for ( var i = 0; i < days.length; i++ ) {
		days[ i ].classList.toggle( 'is-today', days[ i ].getAttribute( 'data-date' ) === today );
	}
	var panels = document.querySelectorAll( '.wkcal__today' );
	for ( var j = 0; j < panels.length; j++ ) {
		panels[ j ].hidden = panels[ j ].getAttribute( 'data-date' ) !== today;
	}
} )();
