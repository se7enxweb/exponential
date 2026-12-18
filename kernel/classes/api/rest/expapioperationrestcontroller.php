<?php
/**
 * The REST side of the operations of the API contract: every operation of expApiOperationCatalogue is a route of the
 * content API, /api/content/v1/<set><path> (expContentApiRestProvider adds routes()). A GET operation reads its input
 * from the path and the query string (a list comma separated), the others from the path and a JSON body. The answer
 * is the JSON the handler gives; errors are application/problem+json with the code of expApiProblem (422 invalid
 * carries the failed checks in errors[]).
 *
 * The content API's checks come first (switched on, rate limit, the key's route scope); then the operation's own:
 * the policy of the user and the scope of the key (expApiOperationCatalogue::run()).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiOperationRestController extends expContentApiRestController
{
    /**
     * @param expApiOperationCatalogue|null $catalogue null: the settings'
     * @return array route name => route: one per path, its methods mapped to doOperation()
     */
    public static function routes( $catalogue = null )
    {
        if ( $catalogue === null )
            $catalogue = expApiOperationCatalogue::fromSettings();
        $paths = array();
        foreach ( $catalogue->operations() as $operation )
            $paths[$operation['path']][$operation['method']] = $operation['id'];
        // the first route that matches wins: /contentclasses/groups before /contentclasses/{id}
        uksort( $paths, array( __CLASS__, 'routeOrder' ) );
        $routes = array();
        foreach ( $paths as $path => $methods )
        {
            $pattern = preg_replace( '/\{([a-zA-Z0-9]+)\}/', ':$1', $path );
            $map = array();
            foreach ( array_keys( $methods ) as $method )
                $map['http-' . strtolower( $method )] = 'operation';
            $name = 'expApiOperation_' . trim( preg_replace( '/[^a-zA-Z0-9]+/', '_', $path ), '_' );
            $routes[$name] = new ezpRestVersionedRoute( new ezpMvcRailsRoute( $pattern, __CLASS__, $map, array( 'operationMap' => json_encode( $methods ) ) ),
                                                        expContentApi::VERSIONS );
        }
        // the file of an export of the set bulk, for a signed address of bulk.contentJobs.download (no operation: a file, not JSON)
        if ( $catalogue->operation( 'bulk.contentJobs.download' ) !== null )
            $routes['expApiOperation_bulk_content_jobs_id_file'] = new ezpRestVersionedRoute(
                new ezpMvcRailsRoute( '/bulk/content-jobs/:id/file', __CLASS__, array( 'http-get' => 'exportFile' ) ), expContentApi::VERSIONS );
        // the PDF of the set export, for a signed address of export.pdfDownload
        if ( $catalogue->operation( 'export.pdfDownload' ) !== null )
            $routes['expApiOperation_export_pdf_id_file'] = new ezpRestVersionedRoute(
                new ezpMvcRailsRoute( '/export/pdf/:id/file', __CLASS__, array( 'http-get' => 'exportFile' ) ), expContentApi::VERSIONS );
        // the file of a signed upload of the set media (media.upload.sign): PUT with the file as the body
        if ( $catalogue->operation( 'media.upload.sign' ) !== null )
            $routes['expApiOperation_media_uploads_id_file'] = new ezpRestVersionedRoute(
                new ezpMvcRailsRoute( '/media/uploads/:uploadId/file', __CLASS__, array( 'http-put' => 'uploadFile' ) ), expContentApi::VERSIONS );
        return $routes;
    }

    /**
     * The order of the routes: segment by segment, a literal before a parameter, so a fixed path is never taken by a
     * parameter of the same set (/groups is not the id "groups"); otherwise by path.
     *
     * @param string $a a path of the catalogue
     * @param string $b
     * @return int
     */
    public static function routeOrder( $a, $b )
    {
        $left = explode( '/', trim( (string)$a, '/' ) );
        $right = explode( '/', trim( (string)$b, '/' ) );
        for ( $i = 0, $n = min( count( $left ), count( $right ) ); $i < $n; $i++ )
        {
            $leftParameter = $left[$i] !== '' && $left[$i][0] === '{';
            $rightParameter = $right[$i] !== '' && $right[$i][0] === '{';
            if ( $leftParameter !== $rightParameter )
                return $leftParameter ? 1 : -1;
            if ( !$leftParameter && $left[$i] !== $right[$i] )
                return strcmp( (string)$a, (string)$b );
        }
        return strcmp( (string)$a, (string)$b );
    }

    /**
     * The file of a signed upload (expApiMediaUploads), for a valid signed address: the signature is the permission, so
     * the request needs no key. It takes one file, of at most the size the upload was signed for, into quarantine and
     * runs graphql.ini MaxUploadSize and UploadCheckList[] on it; media.upload.commit writes it into the draft.
     */
    public function doUploadFile()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        $id = isset( $this->request->variables['uploadId'] ) ? rawurldecode( (string)$this->request->variables['uploadId'] ) : '';
        $expires = isset( $this->request->get['expires'] ) ? (string)$this->request->get['expires'] : '';
        $signature = isset( $this->request->get['signature'] ) ? (string)$this->request->get['signature'] : '';
        if ( !expApiMediaUploads::verify( $id, $expires, $signature ) )
            return $this->problem( 403, 'forbidden', 'The upload address is not valid, or it has expired: sign a new upload (mediaUploadSign).' );
        $record = expApiMediaUploads::fetch( $id );
        if ( $record === null )
            return $this->problem( 404, 'not_found', 'The upload is gone: sign a new one.' );
        $body = (string)$this->request->body;
        $problem = expApiMediaUploads::receiveProblem( $record, strlen( $body ), time() );
        if ( $problem !== null )
            return $this->problem( $problem[0], $problem[1], $problem[2] );
        try
        {
            $record = expApiMediaUploads::receive( $record, $body );
        }
        catch ( expApiProblem $e )
        {
            return $this->problem( 500, 'internal', $e->getMessage() );
        }
        $answer = expApiMediaUploads::answer( $record );
        if ( $record['state'] === expApiMediaUploads::REFUSED )
            return $this->problem( 422, 'refused', 'The file was refused: ' . $answer['reason'] );
        $response = new ezpRestMvcResult();
        $response->status = new expContentApiRestResponse( 200, self::encode( $answer ), array( 'Content-Type' => 'application/json; charset=UTF-8',
                                                                                              'Cache-Control' => 'private, no-store' ) + $this->rateHeaders );
        return $response;
    }

    /**
     * The file of a finished export (expContentJobContentExport), for a valid signed address: the signature is the
     * permission, so the request needs no key; the address lives [BulkApiSettings] ExportLinkTTL seconds.
     */
    public function doExportFile()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        $id = isset( $this->request->variables['id'] ) ? rawurldecode( (string)$this->request->variables['id'] ) : '';
        $expires = isset( $this->request->get['expires'] ) ? (string)$this->request->get['expires'] : '';
        $signature = isset( $this->request->get['signature'] ) ? (string)$this->request->get['signature'] : '';
        if ( !expContentJobStore::validID( $id ) || !expApiBulkOperations::verify( $id, $expires, $signature ) )
            return $this->problem( 403, 'forbidden', 'The address is not valid, or it has expired: ask for a new one (bulkContentJobsDownload, exportPdfDownload).' );
        $job = expContentJob::fetch( $id );
        $class = $job && isset( expApiBulkOperations::FILE_TYPES[$job->type()] ) ? expApiBulkOperations::FILE_TYPES[$job->type()] : null;
        $file = $class !== null ? $class::file( $id ) : '';
        if ( $class === null || $job->state() !== 'done' || !is_file( $file ) )
            return $this->problem( 404, 'not_found', 'The file of this export is gone (finished jobs are purged after [ContentJobSettings] KeepDays).' );
        $result = $job->result();
        $formats = $class::FORMATS;
        $format = isset( $result['format'] ) && isset( $formats[$result['format']] ) ? $result['format'] : (string)key( $formats );
        $name = preg_replace( '/[^A-Za-z0-9._-]/', '', (string)( $result['name'] ?? 'export.' . $format ) );
        $response = new ezpRestMvcResult();
        $response->status = new expContentApiRestResponse( 200, (string)file_get_contents( $file ), array(
            'Content-Type' => $formats[$format] . ( strpos( $formats[$format], 'text/' ) === 0 || $format === 'jsonl' ? '; charset=UTF-8' : '' ),
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff' ) + $this->rateHeaders );
        return $response;
    }

    /**
     * Any method of an operation path: finds the operation of the method, gathers its input, runs it.
     */
    public function doOperation()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        $map = json_decode( (string)$this->request->variables['operationMap'], true );
        $method = strtoupper( substr( (string)$this->request->protocol, 5 ) );
        $catalogue = expApiOperationCatalogue::fromSettings();
        $operation = is_array( $map ) && isset( $map[$method] ) ? $catalogue->operation( $map[$method] ) : null;
        if ( $operation === null )
            return $this->problem( 404, 'not_found', 'There is no such operation here.' );

        $input = array();
        if ( $method === 'GET' )
            $input = expApiOperationCatalogue::coerceQuery( $operation, (array)$this->request->get );
        else
        {
            $body = $this->request->getParsedBody();
            if ( $body === null && trim( (string)$this->request->body ) !== '' )
                return $this->problem( 400, 'bad_request', 'The body must be JSON (Content-Type: application/json).' );
            if ( $body !== null && !is_array( $body ) )
                return $this->problem( 400, 'bad_request', 'The body must be a JSON object.' );
            $input = (array)$body;
        }
        foreach ( $operation['pathParams'] as $param )
        {
            $value = isset( $this->request->variables[$param] ) ? rawurldecode( (string)$this->request->variables[$param] ) : '';
            $input[$param] = expApiOperationCatalogue::coerceScalar( $value, (array)$operation['input']['properties'][$param] );
        }

        $user = eZUser::currentUser();
        $key = class_exists( 'expApiKeyRest' ) ? expApiKeyRest::current() : null;
        $call = new expApiOperationCall( $operation, $user, $key, $this->public, expApiOperationCall::TRANSPORT_REST, $this->context->baseUrl );
        // the REST layer signs in by a header only (a key or an OAuth token), never by a session cookie
        $call->bearer = $this->signedIn;
        // a change of something with an ETag (a draft) is checked against If-Match by its handler
        $call->ifMatch = isset( $_SERVER['HTTP_IF_MATCH'] ) ? (string)$_SERVER['HTTP_IF_MATCH'] : null;
        try
        {
            $answer = $catalogue->run( $operation['id'], $input, $call );
        }
        catch ( expApiProblem $problem )
        {
            return $this->problemOf( $problem );
        }
        $body = self::encode( $answer );
        // the ETag of what the answer is about, when the handler gave one (a draft); else the one of the body
        $etag = $call->etag !== null ? array( 'ETag' => (string)$call->etag ) : array();
        if ( $operation['kind'] === 'query' )
            return $this->answer( $body, 'application/json; charset=UTF-8', $call->cacheTags(), $etag );
        $result = new ezpRestMvcResult();
        $result->status = new expContentApiRestResponse( 200, $body, array( 'Content-Type' => 'application/json; charset=UTF-8',
                                                                            'Cache-Control' => 'private, no-store',
                                                                            'X-Exponential-Schema' => $this->schemaHash() ) + $etag + $this->rateHeaders );
        return $result;
    }

    /**
     * @param expApiProblem $problem
     * @return ezpRestMvcResult
     */
    protected function problemOf( expApiProblem $problem )
    {
        $result = new ezpRestMvcResult();
        $result->status = new expContentApiRestResponse( $problem->status, self::encode( $problem->document() ),
                                                         array( 'Content-Type' => 'application/problem+json; charset=UTF-8',
                                                                'Cache-Control' => 'private, no-store' ) + $this->rateHeaders );
        return $result;
    }
}

?>
