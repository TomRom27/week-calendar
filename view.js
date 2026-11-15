/* Marks today's cell on the client, so the highlight stays correct with full-page caching. */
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
} )();
