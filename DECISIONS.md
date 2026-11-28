# Decisions

- Use Laravel 13 because its supported PHP range includes 8.3–8.5 and its security window extends to March 2028. Target PHP 8.3-compatible dependencies and precompile the browser bundle. [Laravel support policy](https://laravel.com/docs/releases)
- Use a modular monolith and a single InnoDB database. Maintain explicit business ownership on operational records. Serialize changes on their owning records and keep unique constraints at the database boundary. SQLite supports quick local development. Independent InnoDB processes are needed to verify lock behavior. [MySQL locking reads](https://dev.mysql.com/doc/refman/8.4/en/innodb-locking-reads.html)
- The installer has an out-of-band setup key held by the hosting account owner. Setup requires an empty dedicated database. After a partial configuration write, the operator must complete installation using the documented manual procedure.
- Users with a platform role enter a distinct administration area. Platform reads and configuration changes are audited. Financial records use integer minor units and record externally received payments.
- White-label text is escaped on output. Private customer information and QR credentials require online access. Asset distribution is local with no external font requests.
- A release archive remains a development candidate until its installation, critical workflows, licensing and release checklist meet the brief.
