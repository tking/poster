<div style="text-align: right">
<?php
  if (!empty ($PreviousPage)) {
    echo '<a href="<$FirstPage$>">First</a> | ';
    echo '<a href="' . $PreviousPage . '">Previous</a> | ';
  }
  else {
    echo 'First | Previous | ';
  }
  if (!empty ($NextPage)) {
    echo '<a href="' . $NextPage . '">Next</a> | ';
    echo '<a href="<$LastPage$>">Last</a>';
  }
  else {
    echo 'Next | Last';
  }
?>
</div>
