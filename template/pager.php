<p class="pager">
    <a href="<$FirstPage$>">First</a> |
<?php
  if ($PreviousPage)
    echo '    <a href="'.$PreviousPage.'">Previous</a> | ';
  else
    echo '    Previous | ';
  if ($NextPage)
    echo '    <a href="'.$NextPage.'">Next</a> | ';
  else 
    echo '    Next | ';
?> 
    <a href="<$LastPage$>">Last</a>
</p>
