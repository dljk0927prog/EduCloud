<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>语言切换测试</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: #f5f5f5;
        }
        
        .test-section {
            background: white;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .test-button {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            margin: 10px;
        }
        
        .test-button:hover {
            background: #0056b3;
        }
        
        .status {
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
        }
        
        .status.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .status.info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .language-option {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .language-option input[type="radio"] {
            margin-right: 10px;
        }
        
        .language-flag {
            font-size: 20px;
            width: 24px;
            text-align: center;
        }
        
        .language-name {
            font-size: 16px;
        }
    </style>
</head>
<body>
    <h1>🌐 语言切换功能测试</h1>
    
    <div class="test-section">
        <h3>测试说明</h3>
        <p>这个页面用于测试语言切换功能，检查AJAX请求是否正常工作。</p>
    </div>
    
    <div class="test-section">
        <h3>语言选项</h3>
        <div class="language-option">
            <input type="radio" name="language" value="zh" id="zh" checked>
            <label for="zh">
                <span class="language-flag">🇨🇳</span>
                <span class="language-name">简体中文</span>
            </label>
        </div>
        <div class="language-option">
            <input type="radio" name="language" value="en" id="en">
            <label for="en">
                <span class="language-flag">🇺🇸</span>
                <span class="language-name">English</span>
            </label>
        </div>
        
        <button class="test-button" onclick="testLanguageSwitch()">🧪 测试语言切换</button>
        <button class="test-button" onclick="testChangeLanguage('zh')">🇨🇳 切换到中文</button>
        <button class="test-button" onclick="testChangeLanguage('en')">🇺🇸 切换到英文</button>
    </div>
    
    <div class="test-section">
        <h3>测试结果</h3>
        <div id="testOutput">
            <div class="status info">等待测试...</div>
        </div>
    </div>
    
    <script>
        // 测试语言切换功能
        async function testLanguageSwitch() {
            log('🧪 开始测试语言切换功能...', 'info');
            
            try {
                // 测试change_language.php是否存在
                const response = await fetch('change_language.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'language=zh'
                });
                
                if (response.ok) {
                    const data = await response.json();
                    log('✅ 语言切换API正常: ' + JSON.stringify(data), 'success');
                } else {
                    log('❌ 语言切换API返回错误: ' + response.status, 'error');
                }
            } catch (error) {
                log('❌ 语言切换API测试失败: ' + error.message, 'error');
            }
        }
        
        // 测试特定语言切换
        async function testChangeLanguage(lang) {
            log('🔧 尝试切换语言为: ' + lang, 'info');
            
            try {
                const response = await fetch('change_language.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'language=' + encodeURIComponent(lang)
                });
                
                if (response.ok) {
                    const data = await response.json();
                    log('✅ 语言切换成功: ' + JSON.stringify(data), 'success');
                    
                    // 更新单选按钮状态
                    updateLanguageRadioButtons(lang);
                } else {
                    const errorText = await response.text();
                    log('❌ 语言切换失败: ' + response.status + ' - ' + errorText, 'error');
                }
            } catch (error) {
                log('❌ 语言切换出错: ' + error.message, 'error');
            }
        }
        
        // 更新语言单选按钮状态
        function updateLanguageRadioButtons(selectedLang) {
            const zhRadio = document.getElementById('zh');
            const enRadio = document.getElementById('en');
            
            if (zhRadio && enRadio) {
                zhRadio.checked = selectedLang === 'zh';
                enRadio.checked = selectedLang === 'en';
                log('✅ 语言单选按钮状态已更新为: ' + selectedLang, 'success');
            }
        }
        
        // 日志输出函数
        function log(message, type = 'info') {
            const testOutput = document.getElementById('testOutput');
            const statusDiv = document.createElement('div');
            statusDiv.className = `status ${type}`;
            statusDiv.textContent = new Date().toLocaleTimeString() + ': ' + message;
            testOutput.appendChild(statusDiv);
            
            // 保持最新的5条记录
            while (testOutput.children.length > 5) {
                testOutput.removeChild(testOutput.firstChild);
            }
            
            // 同时输出到控制台
            console.log(message);
        }
        
        // 页面加载完成后的初始化
        document.addEventListener('DOMContentLoaded', function() {
            log('✅ 页面加载完成', 'success');
            log('🔧 开始自动测试...', 'info');
            
            // 自动测试语言切换API
            setTimeout(() => {
                testLanguageSwitch();
            }, 500);
        });
        
        // 添加语言选项变化监听
        document.querySelectorAll('input[name="language"]').forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.checked) {
                    log('🔧 语言选项变化: ' + this.value, 'info');
                    testChangeLanguage(this.value);
                }
            });
        });
    </script>
</body>
</html>
