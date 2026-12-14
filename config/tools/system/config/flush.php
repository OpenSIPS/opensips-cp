<?php

$settings = settings();
#################
# start flush	#
#################
if ($action=="flush")
{
require("../../../common/mi_comm.php");
$success = 0;
$mi_connectors=get_all_proxys_by_assoc_id($settings['talk_to_this_assoc_id']);
for ($i=0;$i<count($mi_connectors);$i++){

	// clean error state per connector: a shared $errors array made one
	// failing box blank out the results of every later box
	$errors = array();
	$message=mi_command("config:flush", NULL, $mi_connectors[$i], $errors, true);

	if (empty($errors)) {
		$success++;
	} else {
		// json_encode + HEX flags: the error text may contain quotes or
		// newlines — raw insertion breaks the <script> block
		echo "<script>alert(".json_encode("ERROR: ".mi_error_text($errors),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE).");</script>";
	}
	echo "<br>";
}

if ($success > 0)
	echo "<script>alert('Successfully flushed on $success servers');</script>";
}
#################
# end flush	#
#################

?>
