<?php
session_start();
include "db.php";

// 检查用户是否已登录
if (!isset($_SESSION['user'])) {
    echo "请先登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

echo "<h2>🧪 简化下载测试 - 用户: {$username}</h2>";

// 1. 检查用户文件
echo "<h3>1. 检查用户文件</h3>";
$stmt = $conn->prepare("SELECT id, filename, filepath FROM files WHERE uploader = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $file = $result->fetch_assoc();
    echo "✅ 找到文件: {$file['filename']}<br>";
    echo "文件ID: {$file['id']}<br>";
    echo "文件路径: {$file['filepath']}<br>";
    echo "文件存在: " . (file_exists($file['filepath']) ? '是' : '否') . "<br>";
    
    // 2. 测试创建ZIP
    echo "<h3>2. 测试创建ZIP</h3>";
    echo "<button onclick='testCreateZip()'>测试创建ZIP</button>";
    echo "<div id='zipResult'></div>";
    
} else {
    echo "❌ 没有找到文件<br>";
}

echo "<br><a href='dashboard.php'>返回仪表板</a>";
?>

<script>
async function testCreateZip() {
    const resultDiv = document.getElementById('zipResult');
    resultDiv.innerHTML = '测试中...';
    
    try {
        const response = await fetch('bulk_download.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                file_ids: [<?php echo $result->num_rows > 0 ? $file['id'] : '1' ?>],
                type: 'files'
            })
        });
        
        resultDiv.innerHTML = `响应状态: ${response.status}<br>`;
        
        const responseText = await response.text();
        resultDiv.innerHTML += `响应内容:<br><pre>${responseText}</pre>`;
        
        // 尝试解析JSON
        try {
            const data = JSON.parse(responseText);
            if (data.success) {
                resultDiv.innerHTML += `<br>✅ 成功! 下载链接: ${data.download_url}`;
                
                // 测试下载
                resultDiv.innerHTML += `<br><button onclick='testDownload(\"${data.download_url}\")'>测试下载</button>`;
            } else {
                resultDiv.innerHTML += `<br>❌ 失败: ${data.error}`;
            }
        } catch (jsonError) {
            resultDiv.innerHTML += `<br>❌ JSON解析失败: ${jsonError.message}`;
        }
        
    } catch (error) {
        resultDiv.innerHTML += `<br>❌ 请求异常: ${error.message}`;
    }
}

async function testDownload(filename) {
    const resultDiv = document.getElementById('zipResult');
    resultDiv.innerHTML += '<br>开始下载...';
    
    try {
        const link = document.createElement('a');
        link.href = `bulk_download.php?file=${filename}`;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        resultDiv.innerHTML += '<br>✅ 下载链接已创建';
        
    } catch (error) {
        resultDiv.innerHTML += `<br>❌ 下载失败: ${error.message}`;
    }
}
</script>
