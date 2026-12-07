<?php
declare(strict_types=1);
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' https://covers.openlibrary.org; style-src 'self'; frame-ancestors 'none'; form-action 'self'");
header('Cache-Control: no-store');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
const STATUSES = ['Want to Read','Currently Reading','Read'];
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function post(string $key): string { return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ''; }
function get(string $key, string $default=''): string { return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : $default; }
function number(string $value, int $min, int $max): int {
    $n=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);
    if ($n===false) throw new DomainException('Enter a valid number.'); return $n;
}
function go(string $url='index.php'): never { header('Location: '.$url, true, 303); exit; }
function flash(string $msg): void { $_SESSION['flash']=$msg; }
function csrf(): string { return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">'; }
function form_start(string $action, ?int $book=null): string {
    return '<form method="post" action="index.php">'.csrf().'<input type="hidden" name="action" value="'.h($action).'">'.($book===null?'':'<input type="hidden" name="book_id" value="'.$book.'">');
}
function shelf_options(string $selected=''): string {
    $out=''; foreach(STATUSES as $s) $out.='<option'.($selected===$s?' selected':'').'>'.h($s).'</option>'; return $out;
}
function status(string $s): string { if(!in_array($s,STATUSES,true)) throw new DomainException('Invalid shelf.'); return $s; }
function db(): PDO {
    static $db; if ($db) return $db;
    $file=__DIR__.'/config.local.php'; if(!is_file($file)) throw new RuntimeException('Missing config');
    $c=require $file;
    $db=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$c['database'].';charset=utf8mb4',$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
    return $db;
}
function query(string $sql,array $params=[]): PDOStatement { $s=db()->prepare($sql); $s->execute($params); return $s; }
function one(string $sql,array $params=[]): array|false { return query($sql,$params)->fetch(); }
function uid(): int { return (int)($_SESSION['uid']??0); }
function transaction(callable $fn): mixed { $db=db(); $db->beginTransaction(); try { $r=$fn(); $db->commit(); return $r; } catch(Throwable $e) { $db->rollBack(); throw $e; } }
function cover(?string $url): string { return $url && preg_match('~^https://covers\.openlibrary\.org/b/(?:id|isbn)/[A-Za-z0-9-]+-[SML]\.jpg$~D',$url) ? '<img class="cover" loading="lazy" alt="Book cover" src="'.h($url).'">' : '<div class="cover placeholder" aria-hidden="true">BOOK</div>'; }
function percent(mixed $page,mixed $total): string { return (int)$total>0 ? round(100*(int)$page/(int)$total).'%':'Unknown length'; }
function own_shelf(int $book): array { $r=one('SELECT s.*,b.page_count FROM ShelfEntry s JOIN Book b ON b.book_id=s.book_id WHERE s.user_id=? AND s.book_id=? FOR UPDATE',[uid(),$book]); if(!$r) throw new DomainException('This book is not on your shelf.'); return $r; }
function log_page(int $book,int $page): void { $r=one('SELECT COALESCE(MAX(entry_id),0)+1 AS next_id FROM ProgressLog WHERE user_id=? AND book_id=?',[uid(),$book]); query('INSERT INTO ProgressLog(user_id,book_id,entry_id,page_number,logged_at) VALUES(?,?,?,?,NOW())',[uid(),$book,(int)$r['next_id'],$page]); }
