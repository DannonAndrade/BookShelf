<?php
require __DIR__.'/bootstrap.php';
require __DIR__.'/openlibrary.php';
function add_shelf(int $id,string $s): void {
    $b=one('SELECT page_count FROM Book WHERE book_id=?',[$id]);
    if(!$b) throw new DomainException('Book not found.');
    if(one('SELECT book_id FROM ShelfEntry WHERE user_id=? AND book_id=?',[uid(),$id])) throw new DomainException('This book is already on your shelf.');
    $page=$s==='Read'?(int)$b['page_count']:0;
    query('INSERT INTO ShelfEntry(user_id,book_id,shelf_status,date_added,date_finished,current_page) VALUES(?,?,?,CURDATE(),?,?)',[uid(),$id,$s,$s==='Read'?date('Y-m-d'):null,$page]);
}
function export_csv(): never {
    $rows=query('SELECT b.title,(SELECT GROUP_CONCAT(a.name SEPARATOR ", ") FROM BookAuthor ba JOIN Author a ON a.author_id=ba.author_id WHERE ba.book_id=b.book_id) AS authors,s.shelf_status,s.current_page,b.page_count,s.date_added,s.date_finished,r.rating,r.review_text FROM ShelfEntry s JOIN Book b ON b.book_id=s.book_id LEFT JOIN Review r ON r.user_id=s.user_id AND r.book_id=s.book_id WHERE s.user_id=? ORDER BY b.title',[uid()])->fetchAll();
    header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="bookshelf.csv"');
    $f=fopen('php://output','w'); fputcsv($f,['Title','Authors','Shelf','Current page','Total pages','Added','Finished','Rating','Review'],',','"','');
    foreach($rows as $r){ $r=array_map(static function($v){$v=(string)$v; return preg_match('/^[\s]*[=+@-]|^[\t\r\n]/',$v)?"'".$v:$v;},$r); fputcsv($f,$r,',','"',''); } fclose($f); exit;
}
function actions(): void {
    if($_SERVER['REQUEST_METHOD']!=='POST') return;
    if(!hash_equals($_SESSION['csrf'],post('csrf'))) throw new DomainException('The form expired. Please try again.');
    $action=post('action');
    if($action==='register'){
        $first=post('first'); $last=post('last'); $email=strtolower(post('email')); $password=$_POST['password']??'';
        if(!$first||!$last||strlen($first)>60||strlen($last)>60||strlen($email)>120||!filter_var($email,FILTER_VALIDATE_EMAIL)||!is_string($password)||strlen($password)<8||strlen($password)>72) throw new DomainException('Enter a valid name, email and password (8–72 bytes).');
        if(one('SELECT user_id FROM `User` WHERE email=?',[$email])) throw new DomainException('That email is already registered.');
        query('INSERT INTO `User`(first_name,last_name,email,created_date,password_hash) VALUES(?,?,?,CURDATE(),?)',[$first,$last,$email,password_hash($password,PASSWORD_DEFAULT)]);
        session_regenerate_id(true); $_SESSION['uid']=(int)db()->lastInsertId(); $_SESSION['csrf']=bin2hex(random_bytes(32)); flash('Welcome to BookShelf!'); go('index.php?view=shelves');
    }
    if($action==='login'){
        $r=one('SELECT user_id,password_hash FROM `User` WHERE email=?',[strtolower(post('email'))]); $password=$_POST['password']??'';
        if(!$r||!is_string($password)||!$r['password_hash']||!password_verify($password,$r['password_hash'])) throw new DomainException('Invalid email or password. Register a new account if needed.');
        session_regenerate_id(true); $_SESSION=['uid'=>(int)$r['user_id'],'csrf'=>bin2hex(random_bytes(32))]; go('index.php?view=shelves');
    }
    if(!uid()) throw new DomainException('Please sign in first.');
    if($action==='logout'){ $_SESSION=[]; session_regenerate_id(true); go(); }
    if($action==='goal'){
        $year=number(post('year'),2000,2100); $target=number(post('target'),1,10000);
        query('INSERT INTO ReadingGoal(user_id,target_books,year,start_date,end_date) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE target_books=VALUES(target_books),start_date=VALUES(start_date),end_date=VALUES(end_date)',[uid(),$target,$year,"$year-01-01","$year-12-31"]);
        flash('Reading goal saved.'); go('index.php?view=goals&year='.$year);
    }
    if($action==='import'){
        $key=post('key'); $r=$_SESSION['remote'][$key]??null; if(!$r) throw new DomainException('Search Open Library again before importing.');
        $s=status(post('status')); $id=transaction(function()use($r,$s){$id=import_book($r); add_shelf($id,$s); return $id;}); flash('Book imported and added to your shelf.'); go('index.php?view=book&id='.$id);
    }
    $id=number(post('book_id'),1,2147483647);
    if($action==='add') { transaction(fn()=>add_shelf($id,status(post('status')))); }
    elseif($action==='move') { transaction(function()use($id){
        $r=own_shelf($id); $s=status(post('status')); if($s!=='Read'&&one('SELECT rating FROM Review WHERE user_id=? AND book_id=?',[uid(),$id])) throw new DomainException('Delete your review before moving this book out of Read.');
        $page=$s==='Want to Read'?0:($s==='Read'&&$r['page_count']!==null?(int)$r['page_count']:(int)$r['current_page']);
        $finished=$s==='Read'?($r['date_finished']??date('Y-m-d')):null;
        query('UPDATE ShelfEntry SET shelf_status=?,current_page=?,date_finished=? WHERE user_id=? AND book_id=?',[$s,$page,$finished,uid(),$id]);
        if($page!==(int)$r['current_page']) log_page($id,$page);
    }); }
    elseif($action==='progress') { transaction(function()use($id){
        $r=own_shelf($id); if($r['shelf_status']!=='Currently Reading') throw new DomainException('Move the book to Currently Reading first.');
        $page=number(post('page'),0,$r['page_count']===null?100000:(int)$r['page_count']);
        query('UPDATE ShelfEntry SET current_page=? WHERE user_id=? AND book_id=?',[$page,uid(),$id]); log_page($id,$page);
    }); }
    elseif($action==='review') { transaction(function()use($id){
        $r=own_shelf($id); if($r['shelf_status']!=='Read') throw new DomainException('Only finished books can be reviewed.');
        // The database CHECK constraint is the final safeguard for valid ratings.
        $rating=number(post('rating'),1,5); $text=post('review'); if(strlen($text)>1000) throw new DomainException('Review is limited to 1000 bytes.');
        query('INSERT INTO Review(user_id,book_id,rating,review_text,review_date) VALUES(?,?,?,?,CURDATE()) ON DUPLICATE KEY UPDATE rating=VALUES(rating),review_text=VALUES(review_text),review_date=VALUES(review_date)',[uid(),$id,$rating,$text]);
    }); }
    elseif($action==='delete_review') { transaction(function()use($id){own_shelf($id);query('DELETE FROM Review WHERE user_id=? AND book_id=?',[uid(),$id]);}); }
    elseif($action==='remove') { transaction(function()use($id){own_shelf($id);query('DELETE FROM Review WHERE user_id=? AND book_id=?',[uid(),$id]);query('DELETE FROM ProgressLog WHERE user_id=? AND book_id=?',[uid(),$id]);query('DELETE FROM ShelfEntry WHERE user_id=? AND book_id=?',[uid(),$id]);}); }
    else throw new DomainException('Unknown action.');
    flash('Changes saved.'); go('index.php?view=book&id='.$id);
}
$error=''; $connected=false;
try { db(); $connected=true; actions(); if(uid()&&get('view')==='export') export_csv(); }
catch(DomainException $e){$error=$e->getMessage();}
catch(Throwable $e){error_log('BookShelf: '.$e->getMessage()); $error=$connected?'The database operation failed. No partial transaction was saved.':'Could not connect to the database. Follow the setup instructions and check config.local.php.';}
$view=get('view',uid()?'shelves':'login');
if(!uid()) $view=($view==='register'||($_SERVER['REQUEST_METHOD']==='POST'&&post('action')==='register'))?'register':'login';
if(!in_array($view,['login','register','shelves','catalog','book','goals'],true)) $view='shelves';
if(uid()&&in_array($view,['login','register'],true)) $view='shelves';
$message=$_SESSION['flash']??''; unset($_SESSION['flash']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>BookShelf</title><link rel="stylesheet" href="style.css"></head><body>
<header><div class="nav"><a class="brand" href="index.php">BookShelf<span>.</span></a><?php if(uid()): ?><nav><a href="?view=shelves">My shelves</a><a href="?view=catalog">Find books</a><a href="?view=goals">Goals</a><a href="?view=export">Export CSV</a></nav><?=form_start('logout')?><button class="secondary">Sign out</button></form><?php endif; ?></div></header>
<main><?php if($error): ?><p role="alert" class="notice error"><?=h($error)?></p><?php endif; if($message): ?><p role="status" class="notice"><?=h($message)?></p><?php endif; ?>
<?php if(!$connected): ?><h1>Database setup required</h1><p>Start MySQL and follow README.md. This page will load once the connection succeeds.</p>
<?php elseif(!uid()): ?>
<section class="auth"><p class="eyebrow">YOUR PERSONAL READING TRACKER</p><h1><?=$view==='register'?'Create an account':'Welcome back'?></h1><p>Find your next book and keep your reading in one place.</p><?=form_start($view)?>
<?php if($view==='register'): ?><label>First name<input name="first" required maxlength="60" autocomplete="given-name" value="<?=h(post('first'))?>"></label><label>Last name<input name="last" required maxlength="60" autocomplete="family-name" value="<?=h(post('last'))?>"></label><?php endif; ?>
<label>Email<input type="email" name="email" required maxlength="120" autocomplete="email" value="<?=h(post('email'))?>"></label><label>Password<input type="password" name="password" required <?=$view==='register'?'minlength="8" autocomplete="new-password"':'autocomplete="current-password"'?>></label><button><?=$view==='register'?'Create account':'Sign in'?></button></form><p><?=$view==='register'?'<a href="?view=login">Already registered? Sign in</a>':'<a href="?view=register">New here? Create an account</a>'?></p></section>
<?php else: try { $me=one('SELECT first_name FROM `User` WHERE user_id=?',[uid()]); if(!$me){$_SESSION=[]; throw new DomainException('Account no longer exists. Sign in again.');} ?>
<?php if($view==='shelves'):
$s=get('status','Currently Reading'); if(!in_array($s,STATUSES,true)) $s='Currently Reading';
$sort=get('sort','title'); $min=(int)get('min','0'); $q=get('q');
$stmt=query('CALL GetBooksOnShelf(?,?)',[uid(),$s]); $rows=$stmt->fetchAll(); $stmt->closeCursor();
$rows=array_values(array_filter($rows,fn($r)=>($min===0||(int)$r['rating']>=$min)&&($q===''||stripos($r['title'].' '.$r['authors'],$q)!==false)));
usort($rows,fn($a,$b)=>match($sort){'author'=>strcasecmp($a['authors']??'',$b['authors']??''),'date'=>strcmp($b['date_added'],$a['date_added']),'rating'=>(int)$b['rating']<=>(int)$a['rating'],default=>strcasecmp($a['title'],$b['title'])});
$counts=query('SELECT shelf_status,COUNT(*) AS n FROM ShelfEntry WHERE user_id=? GROUP BY shelf_status',[uid()])->fetchAll(PDO::FETCH_KEY_PAIR);
?><p class="eyebrow">YOUR LIBRARY</p><h1>Hello, <?=h($me['first_name'])?>.</h1><p>Pick up where you left off.</p><div class="stats"><?php foreach(STATUSES as $st): ?><a class="stat <?=$st===$s?'active':''?>" href="?view=shelves&amp;status=<?=urlencode($st)?>"><strong><?=h($counts[$st]??0)?></strong><?=h($st)?></a><?php endforeach; ?></div><h2><?=h($s)?></h2>
<form class="filters" method="get"><input type="hidden" name="view" value="shelves"><input type="hidden" name="status" value="<?=h($s)?>"><label>Search your shelf<input name="q" value="<?=h($q)?>" placeholder="Title or author"></label><label>Sort<select name="sort"><?php foreach(['title'=>'Title','author'=>'Author','date'=>'Date added','rating'=>'Rating'] as $k=>$v): ?><option value="<?=$k?>" <?=$sort===$k?'selected':''?>><?=$v?></option><?php endforeach; ?></select></label><label>Minimum rating<select name="min"><?php for($i=0;$i<=5;$i++): ?><option value="<?=$i?>" <?=$min===$i?'selected':''?>><?=$i===0?'Any':$i?></option><?php endfor; ?></select></label><button>Apply</button></form>
<?php if(!$rows): ?><div class="empty">No books match this shelf. <a href="?view=catalog">Find a book</a></div><?php else: ?><div class="tablewrap"><table><thead><tr><th>Book</th><th>Progress</th><th>Rating</th><th>Added</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><a href="?view=book&amp;id=<?=(int)$r['book_id']?>"><?=h($r['title'])?></a><small><?=h($r['authors']??'Unknown author')?></small></td><td><?=h(percent($r['current_page'],$r['page_count']))?><small><?=h($r['current_page'])?> / <?=h($r['page_count']??'?')?> pages</small></td><td><?=h($r['rating']??'—')?></td><td><?=h($r['date_added'])?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php elseif($view==='catalog'):
$q=get('q'); $genre=get('genre'); if($genre!==''&&!ctype_digit($genre)) $genre=''; $source=get('source','local'); $genres=query('SELECT genre_id,name FROM Genre ORDER BY name')->fetchAll();
?><p class="eyebrow">DISCOVER</p><h1>Find your next read</h1><form method="get" class="filters"><input type="hidden" name="view" value="catalog"><label>Title or author<input name="q" value="<?=h($q)?>" maxlength="120" placeholder="e.g. Tolkien"></label><label>Search in<select name="source"><option value="local" <?=$source==='local'?'selected':''?>>Local catalog</option><option value="remote" <?=$source==='remote'?'selected':''?>>Open Library</option></select></label><label>Local genre<select name="genre"><option value="">All genres</option><?php foreach($genres as $g): ?><option value="<?=(int)$g['genre_id']?>" <?=$genre===(string)$g['genre_id']?'selected':''?>><?=h($g['name'])?></option><?php endforeach; ?></select></label><button>Search</button></form>
<?php if($source==='remote'):
$_SESSION['remote']=[]; if($q!=='') $_SESSION['remote']=remote_books($q); $rows=$_SESSION['remote']; ?><p class="muted">Open Library results. Adding a book imports its metadata and places it on your shelf.</p><div class="cards"><?php foreach($rows as $r): ?><article><?=cover($r['cover'])?><h3><?=h($r['title'])?></h3><p><?=h(implode(', ',$r['authors']))?></p><small><?=h($r['year']??'Unknown year')?> · <?=h($r['pages']??'?')?> pages</small><?=form_start('import')?><input type="hidden" name="key" value="<?=h($r['key'])?>"><select name="status" aria-label="Shelf"><?=shelf_options()?></select><button>Import &amp; add</button></form></article><?php endforeach; ?></div><?php if(!$rows): ?><p>No results. Try a different title or author.</p><?php endif; ?>
<?php else:
$like='%'.$q.'%'; $rows=query('SELECT b.*,(SELECT GROUP_CONCAT(a.name ORDER BY a.name SEPARATOR ", ") FROM BookAuthor ba JOIN Author a ON a.author_id=ba.author_id WHERE ba.book_id=b.book_id) AS authors,(SELECT AVG(r.rating) FROM Review r WHERE r.book_id=b.book_id) AS avg_rating,s.shelf_status FROM Book b LEFT JOIN ShelfEntry s ON s.book_id=b.book_id AND s.user_id=? WHERE (b.title LIKE ? OR EXISTS(SELECT 1 FROM BookAuthor ba JOIN Author a ON a.author_id=ba.author_id WHERE ba.book_id=b.book_id AND a.name LIKE ?)) AND (?="" OR EXISTS(SELECT 1 FROM BookGenre bg WHERE bg.book_id=b.book_id AND bg.genre_id=?)) ORDER BY b.title LIMIT 200',[uid(),$like,$like,$genre,$genre])->fetchAll();
?><div class="cards"><?php foreach($rows as $r): ?><article><?=cover($r['cover_url'])?><h3><a href="?view=book&amp;id=<?=(int)$r['book_id']?>"><?=h($r['title'])?></a></h3><p><?=h($r['authors']??'Unknown author')?></p><small><?=h($r['publication_year']??'?')?> · <?=$r['avg_rating']===null?'Not rated':h(round((float)$r['avg_rating'],1)).'/5'?></small><?php if($r['shelf_status']): ?><p class="pill"><?=h($r['shelf_status'])?></p><?php else: ?><?=form_start('add',(int)$r['book_id'])?><select name="status" aria-label="Shelf"><?=shelf_options()?></select><button>Add to shelf</button></form><?php endif; ?></article><?php endforeach; ?></div><?php if(!$rows): ?><p>No local matches. Try Open Library.</p><?php endif; endif; ?>
<?php elseif($view==='book'):
$id=number(get('id'),1,2147483647); $b=one('SELECT b.*, (SELECT GROUP_CONCAT(a.name ORDER BY a.name SEPARATOR ", ") FROM BookAuthor ba JOIN Author a ON a.author_id=ba.author_id WHERE ba.book_id=b.book_id) AS authors,(SELECT GROUP_CONCAT(g.name ORDER BY g.name SEPARATOR ", ") FROM BookGenre bg JOIN Genre g ON g.genre_id=bg.genre_id WHERE bg.book_id=b.book_id) AS genres FROM Book b WHERE b.book_id=?',[$id]); if(!$b) throw new DomainException('Book not found.');
$s=one('SELECT * FROM ShelfEntry WHERE user_id=? AND book_id=?',[uid(),$id]); $my=one('SELECT * FROM Review WHERE user_id=? AND book_id=?',[uid(),$id]); $reviews=query('SELECT u.first_name,r.rating,r.review_text,r.review_date FROM Review r JOIN `User` u ON u.user_id=r.user_id WHERE r.book_id=? ORDER BY r.review_date DESC',[$id])->fetchAll();
?><a href="?view=catalog">← Back to catalog</a><div class="detail"><?=cover($b['cover_url'])?><div><p class="eyebrow"><?=h($b['genres']??'Unclassified')?></p><h1><?=h($b['title'])?></h1><p><?=h($b['authors']??'Unknown author')?></p><p><?=h($b['publication_year']??'Unknown year')?> · <?=h($b['page_count']??'?')?> pages · ISBN <?=h($b['isbn']??'Not available')?></p><p><?=count($reviews)?h(round(array_sum(array_column($reviews,'rating'))/count($reviews),1)).'/5 from '.count($reviews).' reviews':'No ratings yet'?></p></div></div>
<?php if(!$s): ?><section><?=form_start('add',$id)?><label>Add to shelf<select name="status"><?=shelf_options()?></select></label><button>Add book</button></form></section><?php else: ?><div class="twocol"><section><h2>My shelf</h2><p class="pill"><?=h($s['shelf_status'])?></p><?=form_start('move',$id)?><label>Move to<select name="status"><?=shelf_options($s['shelf_status'])?></select></label><button>Save shelf</button></form><p>Added <?=h($s['date_added'])?><?=$s['date_finished']?' · Finished '.h($s['date_finished']):''?></p><?=form_start('remove',$id)?><p class="muted">Removing also deletes your progress history and review for this book.</p><label class="check"><input type="checkbox" required> Confirm removal</label><button class="danger">Remove from my shelf</button></form></section><section><h2>Reading progress</h2><p class="big"><?=h(percent($s['current_page'],$b['page_count']))?></p><p><?=h($s['current_page'])?> / <?=h($b['page_count']??'?')?> pages</p><?php if($s['shelf_status']==='Currently Reading'): ?><?=form_start('progress',$id)?><label>Current page<input type="number" name="page" min="0" max="<?=h($b['page_count']??100000)?>" value="<?=h($s['current_page'])?>" required></label><button>Update progress</button></form><?php endif; ?><h3>Recent updates</h3><?php $logs=query('SELECT page_number,logged_at FROM ProgressLog WHERE user_id=? AND book_id=? ORDER BY logged_at DESC,entry_id DESC LIMIT 20',[uid(),$id])->fetchAll(); foreach($logs as $l): ?><p class="log">Page <?=h($l['page_number'])?> <small><?=h($l['logged_at'])?></small></p><?php endforeach; if(!$logs): ?><p class="muted">No progress updates yet.</p><?php endif; ?></section></div>
<?php if($s['shelf_status']==='Read'): ?><section><h2>My review</h2><?=form_start('review',$id)?><label>Rating<select name="rating"><?php for($i=1;$i<=5;$i++): ?><option value="<?=$i?>" <?=((int)($my['rating']??5)===$i)?'selected':''?>><?=$i?> / 5</option><?php endfor; ?></select></label><label>Review<textarea name="review" maxlength="1000" rows="4"><?=h($my['review_text']??'')?></textarea></label><button>Save review</button></form><?php if($my): ?><?=form_start('delete_review',$id)?><button class="danger">Delete my review</button></form><?php endif; ?></section><?php endif; endif; ?>
<section><h2>Community reviews</h2><?php foreach($reviews as $r): ?><div class="review"><strong><?=h($r['first_name']??'Reader')?> · <?=h($r['rating'])?>/5</strong><small><?=h($r['review_date'])?></small><p><?=h($r['review_text'])?></p></div><?php endforeach; if(!$reviews): ?><p>No reviews yet.</p><?php endif; ?></section>
<?php elseif($view==='goals'):
$year=number(get('year',date('Y')),2000,2100); $goal=one('SELECT * FROM ReadingGoal WHERE user_id=? AND year=?',[uid(),$year]); $count=one('SELECT COUNT(*) AS n FROM ShelfEntry WHERE user_id=? AND shelf_status="Read" AND date_finished BETWEEN ? AND ?',[uid(),"$year-01-01","$year-12-31"]); ?>
<p class="eyebrow">READING GOALS</p><h1>Make time for books.</h1><form class="filters" method="get"><input type="hidden" name="view" value="goals"><label>Year<input type="number" name="year" min="2000" max="2100" value="<?=$year?>"></label><button>View year</button></form><section><h2><?=$year?> reading goal</h2><p class="big"><?=h($count['n'])?> / <?=h($goal['target_books']??'—')?> books</p><?php if($goal): ?><progress value="<?=min((int)$count['n'],(int)$goal['target_books'])?>" max="<?=(int)$goal['target_books']?>"></progress><?php endif; ?><?=form_start('goal')?><input type="hidden" name="year" value="<?=$year?>"><label>Target books<input type="number" min="1" max="10000" name="target" value="<?=h($goal['target_books']??12)?>" required></label><button>Save goal</button></form></section>
<?php endif; }catch(DomainException $e){ ?><p class="notice error"><?=h($e->getMessage())?></p><?php }catch(Throwable $e){error_log('BookShelf view: '.$e->getMessage()); ?><p class="notice error">Could not load this page. Check the database connection and setup.</p><?php } endif; ?>
</main><footer>BookShelf · CS 4750 Database Systems</footer></body></html>
