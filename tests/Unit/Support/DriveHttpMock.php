<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit\Support;

/**
 * Respostas HTTP simuladas para CCD_Backup_Drive::http() via $GLOBALS['ccd_test']['drive_http'].
 */
final class DriveHttpMock {
	/** @var array<string, mixed> */
	private static array $state = array(
		'upload_location'     => 'https://upload.test/resume/1',
		'remote_files'        => array(),
		'folders'             => array(),
		'fail_token'          => false,
		'empty_token_body'    => false,
		'fail_about'          => false,
		'folder_list_hit'     => false,
		'folder_create_fail'  => false,
		'child_folder_fail'   => false,
		'put_code'            => 200,
		'put_missing_id'      => false,
		'probe_folder_trashed' => false,
		'named_file_id'       => '',
		'remote_match_size'   => null,
	);

	public static function reset(): void {
		self::$state = array(
			'upload_location'      => 'https://upload.test/resume/1',
			'remote_files'         => array(),
			'folders'              => array(),
			'fail_token'           => false,
			'empty_token_body'     => false,
			'fail_about'           => false,
			'folder_list_hit'      => false,
			'folder_create_fail'   => false,
			'child_folder_fail'    => false,
			'put_code'             => 200,
			'put_missing_id'       => false,
			'probe_folder_trashed' => false,
			'named_file_id'        => '',
			'remote_match_size'    => null,
		);
	}

	public static function setFailToken( bool $fail ): void {
		self::$state['fail_token'] = $fail;
	}

	/** @param array<string, mixed> $patch */
	public static function configure( array $patch ): void {
		self::$state = array_merge( self::$state, $patch );
	}

	public static function install(): void {
		$GLOBALS['ccd_test']['drive_http'] = array( self::class, 'handle' );
	}

	/**
	 * @param array<string, mixed> $args
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function handle( string $url, array $args = array() ) {
		$method = strtoupper( (string) ( $args['method'] ?? 'GET' ) );
		if ( self::$state['fail_token'] && str_contains( $url, 'oauth2.googleapis.com/token' ) ) {
			return new \WP_Error( 'ccd_backup_http', 'HTTP 400', array( 'body' => 'bad' ) );
		}
		if ( str_contains( $url, 'oauth2.googleapis.com/token' ) ) {
			if ( self::$state['empty_token_body'] ) {
				return self::raw( 200, '', '{}' );
			}
			return self::raw(
				200,
				'',
				wp_json_encode(
					array(
						'access_token'  => 'access-token',
						'expires_in'    => 3600,
						'refresh_token' => 'refresh-token',
					)
				)
			);
		}
		if ( str_contains( $url, 'drive/v3/about' ) ) {
			if ( self::$state['fail_about'] ) {
				return self::raw( 500, '', 'err' );
			}
			return self::raw( 200, '', wp_json_encode( array( 'user' => array( 'emailAddress' => 'test@example.com' ) ) ) );
		}
		if ( str_contains( $url, 'drive/v3/files/' ) && str_contains( $url, 'fields=id,trashed' ) ) {
			if ( self::$state['probe_folder_trashed'] ) {
				return self::raw( 200, '', wp_json_encode( array( 'id' => 'gone', 'trashed' => true ) ) );
			}
			return self::raw( 200, '', wp_json_encode( array( 'id' => 'folder-ok', 'trashed' => false ) ) );
		}
		if ( str_contains( $url, 'uploadType=resumable' ) && $method === 'POST' ) {
			return self::raw( 200, 'Location: ' . self::$state['upload_location'] . "\r\n", '' );
		}
		if ( str_contains( $url, 'upload.test/resume' ) && $method === 'PUT' ) {
			$code = (int) self::$state['put_code'];
			if ( self::$state['put_missing_id'] ) {
				return self::raw( $code, '', '{}' );
			}
			return self::raw( $code, '', wp_json_encode( array( 'id' => 'uploaded-' . md5( (string) ( $args['body'] ?? '' ) ) ) ) );
		}
		if ( $method === 'DELETE' ) {
			return self::raw( 204, '', '' );
		}
		if ( str_contains( $url, 'drive/v3/files' ) && str_contains( $url, 'fields=id,trashed' ) ) {
			return self::raw( 200, '', wp_json_encode( array( 'id' => 'folder-ok', 'trashed' => false ) ) );
		}
		if ( str_contains( $url, 'drive/v3/files' ) && $method === 'POST' && ! str_contains( $url, 'upload' ) ) {
			if ( self::$state['folder_create_fail'] || self::$state['child_folder_fail'] ) {
				return self::raw( 500, '', 'fail' );
			}
			$body = json_decode( (string) ( $args['body'] ?? '' ), true );
			$id   = 'new-' . md5( wp_json_encode( $body ) );
			if ( is_array( $body ) && ( $body['mimeType'] ?? '' ) === 'application/vnd.google-apps.folder' ) {
				self::$state['folders'][ $body['name'] ?? '' ] = $id;
			}
			return self::raw( 200, '', wp_json_encode( array( 'id' => $id ) ) );
		}
		if ( str_contains( $url, 'drive/v3/files?' ) ) {
			$query = array();
			parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
			$q = (string) ( $query['q'] ?? '' );
			if ( self::$state['named_file_id'] !== '' && str_contains( $q, 'name=' ) && ! str_contains( $q, 'mimeType=' ) ) {
				return self::raw(
					200,
					'',
					wp_json_encode(
						array(
							'files' => array(
								array(
									'id'   => self::$state['named_file_id'],
									'name' => 'plugin-latest.zip',
									'size' => 10,
								),
							),
						)
					)
				);
			}
			if ( self::$state['remote_match_size'] !== null && str_contains( $q, 'in parents' ) && ! str_contains( $q, 'mimeType=' ) ) {
				return self::raw(
					200,
					'',
					wp_json_encode(
						array(
							'files' => array(
								array(
									'id'   => 'remote-match',
									'name' => 'match.ccdbackup',
									'size' => (int) self::$state['remote_match_size'],
								),
							),
						)
					)
				);
			}
			if ( str_contains( $q, 'mimeType=' ) && str_contains( $q, 'folder' ) ) {
				if ( self::$state['folder_list_hit'] ) {
					return self::raw(
						200,
						'',
						wp_json_encode(
							array(
								'files' => array(
									array(
										'id'   => 'listed-folder',
										'name' => 'Convivendo',
									),
								),
							)
						)
					);
				}
				foreach ( self::$state['folders'] as $name => $id ) {
					if ( str_contains( $q, $name ) ) {
						return self::raw( 200, '', wp_json_encode( array( 'files' => array( array( 'id' => $id, 'name' => $name ) ) ) ) );
					}
				}
				return self::raw( 200, '', wp_json_encode( array( 'files' => array() ) ) );
			}
			$files = self::$state['remote_files'];
			if ( empty( $files ) ) {
				$files = array(
					array( 'id' => 'remote-1', 'name' => 'old.ccdbackup', 'size' => 100, 'createdTime' => '2020-01-01T00:00:00Z' ),
					array( 'id' => 'remote-2', 'name' => 'newer.ccdbackup', 'size' => 200, 'createdTime' => '2021-01-01T00:00:00Z' ),
				);
			}
			return self::raw( 200, '', wp_json_encode( array( 'files' => $files ) ) );
		}
		return self::raw( 404, '', 'not found' );
	}

	/**
	 * @return array{code:int,headers:string,body:string}
	 */
	private static function raw( int $code, string $headers, string $body ): array {
		return array(
			'code'    => $code,
			'headers' => $headers,
			'body'    => $body,
		);
	}
}