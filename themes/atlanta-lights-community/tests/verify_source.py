from pathlib import Path
import json,subprocess,shutil,re
r=Path(__file__).resolve().parents[1]
for n in ('style.css','index.php','functions.php','inc/portfolio-release-guard.php'):
    assert (r/n).is_file(),n
assert 'GPL-2.0-or-later' in (r/'style.css').read_text()
assert 'GEO_PORTFOLIO_ENABLE_EXTERNAL_INTEGRATIONS' in (r/'inc/portfolio-release-guard.php').read_text()
assert 'return [];' in (r/'inc/keyword-research.php').read_text()
assert 'CLA_RESEARCH_JSON' not in (r/'inc/keyword-research.php').read_text()
original_manifest=(r/'inc/image-manifest.php').read_text()
for n in re.findall(r"'file'=>'([^']+\.webp)'",original_manifest):
    assert (r/'assets/import-pending'/n).is_file(),n
for f in r.rglob('*.json'):json.loads(f.read_text())
for f in r.rglob('*.js'):subprocess.run(['node','--check',str(f)],check=True)
for f in r.rglob('*'):
    if f.is_file() and f.suffix in {'.php','.js','.json','.css','.md'}:
        assert not re.search(r'(?i)christmaslightsatlantaga\.com|api\.leadconnectorhq\.com|link\.msgsndr\.com|gh[pousr]_[A-Za-z0-9]{30,}|AIza[A-Za-z0-9_-]{35}|-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----',f.read_text()),str(f)
if shutil.which('php'):
    for f in r.rglob('*.php'):subprocess.run(['php','-l',str(f)],check=True)
else:print('PHP lint NOT RUN (PHP CLI unavailable)')
print('PASS: source structure, original license, media references, JSON, JavaScript, credential and legacy URL marker checks')
