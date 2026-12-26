<?php
// Usage: wp eval-file export-db.php /private/path/backup.sql.gz
// Exports this site's tables through WordPress's own database connection.
global $wpdb;
$db  = $wpdb->dbh;
if ( file_exists( $args[0] ) ) {
	exit( "File already exists\n" );
}
$out = gzopen( $args[0], 'wb9' ) or exit( "Cannot create file\n" );
gzwrite( $out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n" );
mysqli_query( $db, 'START TRANSACTION WITH CONSISTENT SNAPSHOT' );
$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
foreach ( $tables as $table ) {
	$create = mysqli_fetch_row( mysqli_query( $db, "SHOW CREATE TABLE `$table`" ) );
	gzwrite( $out, "DROP TABLE IF EXISTS `$table`;\n{$create[1]};\n" );
	$rows  = mysqli_query( $db, "SELECT * FROM `$table`" ) or exit( "FAILED $table\n" );
	$count = 0;
	while ( $row = mysqli_fetch_row( $rows ) ) {
		$values = array_map( static fn( $v ) => null === $v ? 'NULL' : "'" . mysqli_real_escape_string( $db, $v ) . "'", $row );
		gzwrite( $out, "INSERT INTO `$table` VALUES (" . implode( ',', $values ) . ");\n" );
		++$count;
	}
	echo "$table $count\n";
}
gzwrite( $out, "-- EXPORT COMPLETE\n" );
gzclose( $out );
echo count( $tables ) . " tables, complete\n";
