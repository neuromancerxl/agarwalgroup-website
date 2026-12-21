<?php
/** Exact citation examples; pure formatter checks, with no WordPress/database writes. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
require dirname( __DIR__ ) . '/inc/publications.php';
$cases = array(
	array( 'label' => 'No authors', 'authors' => array(), 'expected' => '' ),
	array( 'label' => 'Only Ritesh', 'authors' => array( 'Ritesh Agarwal' ), 'expected' => 'R. Agarwal' ),
	array( 'label' => 'One other; Ritesh first', 'authors' => array( 'Ritesh Agarwal', 'Alice Alpha' ), 'expected' => 'A. Alpha, R. Agarwal' ),
	array( 'label' => 'Two others; Ritesh between', 'authors' => array( 'Alice Alpha', 'Ritesh Agarwal', 'Bob Beta' ), 'expected' => 'A. Alpha, B. Beta, R. Agarwal' ),
	array( 'label' => 'Exactly three others', 'authors' => array( 'Alice Alpha', 'Bob Beta', 'Cara Gamma', 'Ritesh Agarwal' ), 'expected' => 'A. Alpha, B. Beta, C. Gamma, R. Agarwal' ),
	array( 'label' => 'Four others; Ritesh first', 'authors' => array( 'Ritesh Agarwal', 'Alice Alpha', 'Bob Beta', 'Cara Gamma', 'Drew Delta' ), 'expected' => 'A. Alpha, B. Beta, C. Gamma et al., R. Agarwal' ),
	array( 'label' => 'Five others; Ritesh between', 'authors' => array( 'Alice Alpha', 'Bob Beta', 'Ritesh Agarwal', 'Cara Gamma', 'Drew Delta', 'Evan Epsilon' ), 'expected' => 'A. Alpha, B. Beta, C. Gamma et al., R. Agarwal' ),
	array( 'label' => 'Three authors without Ritesh', 'authors' => array( 'Alice Alpha', 'Bob Beta', 'Cara Gamma' ), 'expected' => 'A. Alpha, B. Beta, C. Gamma' ),
	array( 'label' => 'Four authors without Ritesh', 'authors' => array( 'Alice Alpha', 'Bob Beta', 'Cara Gamma', 'Drew Delta' ), 'expected' => 'A. Alpha, B. Beta, C. Gamma et al.' ),
	array( 'label' => 'Other Agarwal is not moved', 'authors' => array( 'Rohit Agarwal', 'Alice Alpha' ), 'expected' => 'R. Agarwal, A. Alpha' ),
	array( 'label' => 'Incomplete flag cannot force et al.', 'authors' => array( 'Alice Alpha', 'Ritesh Agarwal' ), 'authorsIncomplete' => true, 'expected' => 'A. Alpha, R. Agarwal' ),
	array( 'label' => 'Duplicate group-author variants get one credit', 'authors' => array( 'Alice Alpha', 'Ritesh Agarwal', 'R. Agarwal' ), 'expected' => 'A. Alpha, R. Agarwal' ),
);
foreach ( array( 'Ritesh Agarwal', 'R. Agarwal', 'R Agarwal', 'Agarwal, Ritesh', 'Agarwal, R.' ) as $alias ) {
	$cases[] = array( 'label' => 'Three others with ' . $alias, 'authors' => array( 'Alice Alpha', $alias, 'Bob Beta', 'Cara Gamma' ), 'expected' => 'A. Alpha, B. Beta, C. Gamma, R. Agarwal' );
}
foreach ( $cases as &$case ) { $case['actual'] = agarwal_paper_authors( $case ); }
unset( $case );
echo json_encode( $cases, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ), "\n";
