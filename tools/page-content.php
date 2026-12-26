<?php
/**
 * Starting content for each page, by address. Facts the city has not supplied are marked, never guessed.
 * Used by tests/seed.php (new site) and tools/upgrade-0.3.0.php (existing test site).
 */
defined( 'ABSPATH' ) || exit;

$b    = static fn( string $name, array $attrs = array() ) => get_comment_delimited_block_content( "lucena/$name", $attrs, '' ) . "\n\n";
$todo = static fn( string $items, string $source, string $title = 'Content needed' ) => $b( 'content-needed', compact( 'title', 'items', 'source' ) );
$h    = static fn( string $text, string $id = '' ) => '<!-- wp:heading' . ( $id ? ' {"anchor":"' . $id . '"}' : '' ) . ' --><h2 class="wp-block-heading"' . ( $id ? " id=\"$id\"" : '' ) . ">$text</h2><!-- /wp:heading -->\n\n";
$p    = static fn( string $text ) => "<!-- wp:paragraph --><p>$text</p><!-- /wp:paragraph -->\n\n";
$ul   = static fn( array $items ) => '<!-- wp:list --><ul class="wp-block-list">' . implode( '', array_map( static fn( $i ) => "<!-- wp:list-item --><li>$i</li><!-- /wp:list-item -->", $items ) ) . "</ul><!-- /wp:list -->\n\n";

return array(
	'the-city/barangays'                               => $b( 'places', array( 'kind' => 'barangay', 'needed' => "Official list of barangays\nBarangay hall address and phone number for each" ) ),
	'the-city/landmarks'                               => $b( 'places', array( 'kind' => 'landmark', 'needed' => "Approved list of landmarks\nPhotograph and short description of each" ) ),
	'governance/mayor'                                 => $b( 'officials', array( 'branch' => 'mayor', 'needed' => "Approved name, title and biography\nOfficial photograph" ) ),
	'governance/vice-mayor-and-sangguniang-panlungsod' => $b( 'officials', array( 'title' => 'City Vice Mayor', 'branch' => 'vice-mayor', 'needed' => "Approved name, title and biography\nOfficial photograph" ) ) . $b( 'officials', array( 'title' => 'Sangguniang Panlungsod', 'branch' => 'sanggunian', 'needed' => "Approved names and committees\nOfficial photographs" ) ),
	'governance/departments-and-offices'               => $b( 'offices', array( 'needed' => 'Office names, heads, services, locations and contact details' ) ),
	'governance/gad-corner'                            => $h( 'Programs' ) . $todo( 'Gender and Development programs and schedules', 'City Government' ) . $h( 'Plans and reports' ) . $todo( 'GAD plan and budget, and accomplishment reports, as PDF files', 'City Government' ) . $h( 'Contact' ) . $todo( 'GAD focal person’s office and contact details', 'City Government' ),
	'business/permits'                                 => $h( 'Register a new business', 'new' ) . $todo( "Step-by-step process\nWhere to apply and office hours\nFees and processing time", 'BPLO' ) . $h( 'Renew a business permit', 'renew' ) . $todo( "Step-by-step process\nRenewal period and penalties\nFees and processing time", 'BPLO' ) . $h( 'List of requirements', 'requirements' ) . $todo( "Requirements for new applications\nRequirements for renewals\nForms to download", 'BPLO' ) . $p( 'Have a question about permits? <a href="/contact/">Send a message</a> and choose “Business question”.' ),
	'contact'                                          => $b( 'contact-details' ) . $b( 'contact-form', array( 'text' => 'Ask a question or send feedback to the City Government.' ) ),
	'events'                                           => $b( 'events' ),
	'privacy-notice'                                   => $todo( "Review and approval of the draft below\nName and contact details of the data protection officer\nHow long messages may be kept", 'Data protection officer', 'Draft, not yet approved' )
		. $h( 'What this website collects' ) . $p( 'When you send a message through the contact form, the website stores your name, email address, phone number if you give one, the topic and your message.' )
		. $h( 'Why it is collected' ) . $p( 'Your details are used to answer your message and to pass it to the office concerned.' )
		. $h( 'How it is kept' ) . $ul( array( 'Messages are stored in a private part of the website that only authorized staff can open.', 'A copy may be sent by email to the office that handles it.', 'Messages are deleted automatically after a set period.', 'To limit repeated messages, the website keeps a coded version of your internet address for one hour.' ) )
		. $h( 'What is saved on your device' ) . $p( 'Your browser remembers that you have seen the opening animation and any welcome message, so they are not repeated on every page. This website does not use advertising or tracking cookies.' )
		. $h( 'Your rights' ) . $p( 'Under the Data Privacy Act of 2012 (Republic Act No. 10173), you may ask to see, correct or delete your personal data, object to its use, and file a complaint with the <a href="https://privacy.gov.ph/">National Privacy Commission</a>.' ),
	'accessibility'                                    => $todo( "Review and approval of the draft below\nOffice that will handle accessibility problems", 'City Government', 'Draft, not yet approved' )
		. $h( 'Our aim' ) . $p( 'We want everyone to be able to use this website, including people who use a keyboard, a screen reader, larger text or a small phone. We are working towards the Web Content Accessibility Guidelines (WCAG) 2.2, Level AA.' )
		. $h( 'What to expect' ) . $ul( array( 'Pages can be used with a keyboard alone.', 'Text can be enlarged without losing content.', 'Animations are switched off if your device asks for reduced motion.' ) )
		. $h( 'Known limits' ) . $p( 'Some public documents are scanned files that screen readers may not be able to read.' )
		. $h( 'Tell us about a problem' ) . $p( 'If something on this website is hard to use, please <a href="/contact/">send us a message</a> and say which page you were on.' ),
);
