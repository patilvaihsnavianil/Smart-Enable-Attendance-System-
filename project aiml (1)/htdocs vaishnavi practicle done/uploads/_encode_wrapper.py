import sys, os, json, subprocess, time

sys.path.insert(0, r'C:\\Users\\Pratik\\AppData\\Roaming\\Python\\Python313\\site-packages')
sys.path.insert(0, r'C:\\Program Files\\Python313\\Lib\\site-packages')

log_file  = r'D:\\XAMPP\\htdocs\\uploads\\_encode_log.txt'
done_file = r'D:\\XAMPP\\htdocs\\uploads\\_encode_done.txt'

cmd = [
    sys.executable,
    r'D:\\XAMPP\\htdocs\\encode_faces.py',
    '--photos',    r'D:\\XAMPP\\htdocs/uploads/student_photos',
    '--encodings', r'D:\\XAMPP\\htdocs/uploads/face_encodings',
    '--url',       'http://localhost:8080',
    '--key',       '9b8f8807ea2dbb339f5b21bcd2202fcc0e0a35959f6bf5701ae3709cf528424b',
    '--force',
]

output = ''
try:
    proc = subprocess.Popen(cmd, stdout=subprocess.PIPE, stderr=subprocess.STDOUT,
                            text=True, bufsize=1)
    for line in proc.stdout:
        output += line
        with open(log_file, 'w', encoding='utf-8') as f:
            f.write(output)
    proc.wait()
    exit_code = proc.returncode
except Exception as e:
    output += 'ERROR: ' + str(e)
    exit_code = 1

encoded = output.count('Saved')
failed  = output.count('✗')
skipped = output.count('[SKIP]')
success = exit_code == 0 and 'Traceback' not in output and 'Please install' not in output

result = {
    'success': success,
    'exit_code': exit_code,
    'encoded': encoded,
    'failed': failed,
    'skipped': skipped,
    'output': output,
    'message': f'Done! {encoded} encoded, {failed} failed, {skipped} skipped.' if success else 'Finished with errors.',
}
with open(done_file, 'w', encoding='utf-8') as f:
    json.dump(result, f)
