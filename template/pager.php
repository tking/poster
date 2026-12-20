<nav class="pager" aria-label="Pagination">
    <a class="pager-btn" href="<$FirstPage$>">&laquo; First</a>
<?php
  if (!empty ($PreviousPage))
    echo '    <a class="pager-btn" href="'.$PreviousPage.'">&lsaquo; Previous</a>' . "\n";
  else
    echo '    <span class="pager-btn is-disabled">&lsaquo; Previous</span>' . "\n";
  if (!empty ($NextPage))
    echo '    <a class="pager-btn" href="'.$NextPage.'">Next &rsaquo;</a>' . "\n";
  else
    echo '    <span class="pager-btn is-disabled">Next &rsaquo;</span>' . "\n";
?>
    <a class="pager-btn" href="<$LastPage$>">Last &raquo;</a>
</nav>
