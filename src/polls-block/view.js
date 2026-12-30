import { store, getContext } from '@wordpress/interactivity';

const { state } = store( 'buntywp-polls', {
	state: {
		get totalVoteCount() {
			const context = getContext();
			return context.totalVotes;
		},
		get userLoggedin() {
			const context = getContext();
			return context.isLoggedIn;
		},
	},
	actions: {
		toggleVote: () => {
			const context = getContext();

			// Return, if already voted or not loggedin.
			if ( context.userVoted || ! context.canUserVote ) {
				return;
			}

			// The poll may have ended while the page was open.
			if ( context.endTime && Date.now() >= context.endTime * 1000 ) {
				context.pollClosed = true;
				context.canUserVote = false;
				return;
			}

			const index = context.item.id;
			context.options[ index ].votes =
				( context.options[ index ].votes || 0 ) + 1;
			context.userSelection = index;
			context.options = context.options;
			context.totalVotes = Number( context.totalVotes + 1 );
			context.userVoted = true;
			saveVoteToServer( context );
		},
		getPercentage: () => {
			const context = getContext();
			if ( context.totalVotes === 0 ) {
				return '0%';
			}
			const index = context.item.id;
			const percentage =
				( context.options[ index ].votes / context.totalVotes ) * 100;
			return `${ percentage.toFixed( 0 ) }%`;
		},

		getUserSelection: () => {
			const context = getContext();
			const index = context.item.id;
			return ! (
				parseInt( context.options[ index ].id ) ===
				parseInt( context.userSelection )
			);
		},
	},
} );

/**
 * Save the vote to the server via AJAX.
 *
 * @param {Object} context Poll Context.
 */
function saveVoteToServer( context ) {
	fetch( state.ajaxUrl, {
		method: 'POST',
		headers: {
			'Content-Type': 'application/x-www-form-urlencoded',
		},
		body: new URLSearchParams( {
			action: 'save_poll_vote',
			nonce: state.nonce,
			// Leave out the images: the server takes them from the block.
			context: JSON.stringify( context, ( key, value ) =>
				[ 'imageUrl', 'imageAlt' ].includes( key ) ? undefined : value
			),
		} ),
	} )
		.then( ( response ) => response.json() )
		.then( ( result ) => {
			if ( result.success !== false ) {
				return;
			}

			// The server refused the vote, because the poll is closed.
			context.options[ context.userSelection ].votes--;
			context.totalVotes--;
			context.userSelection = '';
			context.userVoted = false;
			context.canUserVote = false;
			context.pollClosed = true;
		} )
		.catch( ( error ) => {
			// eslint-disable-next-line no-console
			console.error( 'Error saving vote:', error );
		} );
}
