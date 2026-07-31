<?php
/**
 * 调试配置文件
 * 可以通过修改这些常量来开启/关闭不同的调试功能
 */

// 基础调试设置
define('DEBUG_MODE', true);                    // 总开关：true=开启调试，false=关闭调试
define('DEBUG_LOG_FILE', 'debug.log');         // 调试日志文件路径
define('DEBUG_DISPLAY_ERRORS', true);          // 是否显示PHP错误
define('DEBUG_LOG_LEVEL', 'ALL');              // 日志级别：ALL, ERROR, WARNING, INFO

// 数据库调试
define('DEBUG_DB_QUERIES', true);              // 是否记录数据库查询
define('DEBUG_DB_PARAMS', true);               // 是否记录查询参数
define('DEBUG_DB_TIMING', true);               // 是否记录查询执行时间

// 文件操作调试
define('DEBUG_FILE_OPERATIONS', true);         // 是否记录文件操作
define('DEBUG_UPLOAD', true);                  // 是否记录上传操作
define('DEBUG_DOWNLOAD', true);                // 是否记录下载操作

// API调试
define('DEBUG_API_CALLS', true);               // 是否记录API调用
define('DEBUG_API_RESPONSES', true);           // 是否记录API响应
define('DEBUG_API_TIMING', true);              // 是否记录API响应时间

// 会话调试
define('DEBUG_SESSION', true);                 // 是否记录会话信息
define('DEBUG_USER_ACTIONS', true);            // 是否记录用户操作

// 调试函数
function debug_log($message, $data = null, $level = 'INFO') {
    if (!DEBUG_MODE) return;
    
    // 检查日志级别
    $levels = ['ERROR' => 1, 'WARNING' => 2, 'INFO' => 3, 'ALL' => 4];
    $current_level = $levels[DEBUG_LOG_LEVEL] ?? 4;
    $message_level = $levels[$level] ?? 3;
    
    if ($message_level > $current_level) return;
    
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] [$level] $message";
    
    if ($data !== null) {
        if (is_array($data) || is_object($data)) {
            $log_message .= " - " . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        } else {
            $log_message .= " - " . $data;
        }
    }
    
    $log_message .= "\n";
    
    // 写入日志文件
    file_put_contents(DEBUG_LOG_FILE, $log_message, FILE_APPEND | LOCK_EX);
    
    // 如果开启了错误显示，也在页面上显示
    if (DEBUG_DISPLAY_ERRORS && $level === 'ERROR') {
        echo "<div style='background:red;color:white;padding:10px;margin:10px;border-radius:5px;'>";
        echo "<strong>DEBUG ERROR:</strong> $message";
        if ($data !== null) {
            echo "<pre>" . print_r($data, true) . "</pre>";
        }
        echo "</div>";
    }
}

// 数据库调试函数
function debug_db_query($sql, $params = null, $execution_time = null) {
    if (!DEBUG_DB_QUERIES) return;
    
    $debug_data = ['sql' => $sql];
    
    if (DEBUG_DB_PARAMS && $params !== null) {
        $debug_data['params'] = $params;
    }
    
    if (DEBUG_DB_TIMING && $execution_time !== null) {
        $debug_data['execution_time'] = $execution_time . 'ms';
    }
    
    debug_log('数据库查询', $debug_data, 'INFO');
}

// API调试函数
function debug_api_call($endpoint, $method, $data = null, $response = null, $timing = null) {
    if (!DEBUG_API_CALLS) return;
    
    $debug_data = [
        'endpoint' => $endpoint,
        'method' => $method
    ];
    
    if (DEBUG_API_RESPONSES && $data !== null) {
        $debug_data['request_data'] = $data;
    }
    
    if (DEBUG_API_RESPONSES && $response !== null) {
        $debug_data['response'] = $response;
    }
    
    if (DEBUG_API_TIMING && $timing !== null) {
        $debug_data['response_time'] = $timing . 'ms';
    }
    
    debug_log('API调用', $debug_data, 'INFO');
}

// 文件操作调试函数
function debug_file_operation($operation, $file_path, $result = null, $error = null) {
    if (!DEBUG_FILE_OPERATIONS) return;
    
    $debug_data = [
        'operation' => $operation,
        'file_path' => $file_path
    ];
    
    if ($result !== null) {
        $debug_data['result'] = $result;
    }
    
    if ($error !== null) {
        $debug_data['error'] = $error;
    }
    
    $level = $error ? 'ERROR' : 'INFO';
    debug_log('文件操作', $debug_data, $level);
}

// 用户操作调试函数
function debug_user_action($action, $user_id = null, $details = null) {
    if (!DEBUG_USER_ACTIONS) return;
    
    $debug_data = [
        'action' => $action,
        'user_id' => $user_id ?? ($_SESSION['user_id'] ?? 'unknown'),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
    ];
    
    if ($details !== null) {
        $debug_data['details'] = $details;
    }
    
    debug_log('用户操作', $debug_data, 'INFO');
}

// 性能调试函数
function debug_performance($operation, $start_time) {
    $end_time = microtime(true);
    $execution_time = round(($end_time - $start_time) * 1000, 2);
    
    debug_log('性能监控', [
        'operation' => $operation,
        'execution_time_ms' => $execution_time
    ], 'INFO');
    
    return $execution_time;
}

// 初始化调试设置
if (DEBUG_MODE) {
    // 开启错误报告
    if (DEBUG_DISPLAY_ERRORS) {
        error_reporting(E_ALL);
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
    }
    
    // 设置错误处理
    set_error_handler(function($errno, $errstr, $errfile, $errline) {
        debug_log("PHP错误: $errstr", [
            'errno' => $errno,
            'file' => $errfile,
            'line' => $errline
        ], 'ERROR');
    });
    
    // 设置异常处理
    set_exception_handler(function($exception) {
        debug_log("未捕获的异常: " . $exception->getMessage(), [
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString()
        ], 'ERROR');
    });
    
    // 记录页面访问
    debug_log('页面访问', [
        'script' => $_SERVER['SCRIPT_NAME'] ?? 'unknown',
        'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
        'url' => $_SERVER['REQUEST_URI'] ?? 'unknown',
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
    ], 'INFO');
}
?>
