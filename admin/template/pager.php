<div style="text-align: right">
  <a href="<$FirstPage$>">First</a> |
<?php
  if (!empty ($PreviousPage))
    echo '<a href="'.$PreviousPage.'">Previous</a> | ';
  else
    echo 'Previous | ';
  if (!empty ($NextPage))
    echo '<a href="'.$NextPage.'">Next</a> | ';
  else 
    echo 'Next | ';
?> 
<a href="<$LastPage$>">Last</a>
</div>
