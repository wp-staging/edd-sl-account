module.exports = function( grunt ) {
	grunt.initConfig( {
		compress: {
			main: {
				options: {
					archive: 'edd-sl-account.zip',
				},
				files: [
					{ src: [ 'edd-sl-account.php' ], dest: '/', filter: 'isFile' },
					{ src: [ 'includes/**' ], dest: '/' },
					{ src: [ 'assets/build/**' ], dest: '/' },
					{ src: [ 'vendor/**' ], dest: '/' },
				],
			},
		},
	} );
	grunt.registerTask( 'default', [ 'compress' ] );

	grunt.loadNpmTasks( 'grunt-contrib-compress' );
};
