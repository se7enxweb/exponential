## 2026-12-18: Cache writes of the PostgreSQL DFS cluster no longer wait for a synchronous standby

### Updated

- Updated: expDFSFileHandlerPostgresqlBackend commits transactions that write only ezdfsfile_cache with `SET LOCAL synchronous_commit = local` (file.ini `[eZDFSClusteringSettings] DBCacheSynchronousCommit`, default local, `inherit` keeps the server's setting). A cache write outside a transaction gets one of its own; a transaction that also writes ezdfsfile commits with the server's setting. With a synchronous standby, each cache generation row no longer waits for the standby's flush. A server that speaks PostgreSQL's protocol but refuses the setting (CockroachDB, Spanner's PGAdapter) is detected on the connection's first cache write, which then runs as before.
