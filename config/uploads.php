<?php

/**
 * Direct browser uploads (App\Services\UploadService): the browser PUTs a file to a presigned URL under the
 * temporary prefix, the form submits the signed token it got, and saving the record moves the object into place.
 */
return [

    /** The S3-compatible disk of config/filesystems.php that receives the uploads. */
    'disk' => 'bucket',

    /** Prefix of the objects uploaded but not saved yet; `uploads:prune` deletes the stale ones. */
    'tmp_prefix' => 'tmp/uploads',

    /** Minutes the presigned PUT URL stays valid. */
    'presign_minutes' => 10,

    /** Hours an upload token stays valid; temporary objects older than this are pruned. */
    'token_hours' => 24,

    /** Largest file a presigned URL is handed out for, in kilobytes. */
    'max_size_kb' => (int) env('UPLOAD_MAX_KB', 10240),

];
