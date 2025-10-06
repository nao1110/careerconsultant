// キャリトレ - メインJavaScript

document.addEventListener('DOMContentLoaded', function() {
    
    // アラートの自動非表示
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        if (!alert.classList.contains('alert-permanent')) {
            setTimeout(() => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }, 5000);
        }
    });

    // フォームバリデーション
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // パスワード表示/非表示切り替え
    const passwordToggles = document.querySelectorAll('.password-toggle');
    passwordToggles.forEach(toggle => {
        toggle.addEventListener('click', function() {
            const input = document.querySelector(this.dataset.target);
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    });

    // 予約フォームの複数選択検証
    const appointmentForm = document.querySelector('form[action*="appointments.php"][action*="create"]');
    if (appointmentForm) {
        appointmentForm.addEventListener('submit', function(event) {
            const checkboxes = appointmentForm.querySelectorAll('input[name="appointment_dates[]"]:checked');
            
            if (checkboxes.length === 0) {
                event.preventDefault();
                event.stopPropagation();
                
                // エラーメッセージを表示
                let errorDiv = appointmentForm.querySelector('.appointment-error');
                if (!errorDiv) {
                    errorDiv = document.createElement('div');
                    errorDiv.className = 'alert alert-danger appointment-error mt-3';
                    appointmentForm.insertBefore(errorDiv, appointmentForm.querySelector('button[type="submit"]').parentElement);
                }
                errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>少なくとも1つの日時を選択してください。';
                
                // エラーメッセージにスクロール
                errorDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                return false;
            } else {
                // エラーメッセージを削除
                const errorDiv = appointmentForm.querySelector('.appointment-error');
                if (errorDiv) {
                    errorDiv.remove();
                }
            }
        });
        
        // チェックボックスが変更された時にエラーメッセージを削除
        const checkboxes = appointmentForm.querySelectorAll('input[name="appointment_dates[]"]');
        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const errorDiv = appointmentForm.querySelector('.appointment-error');
                if (errorDiv && appointmentForm.querySelectorAll('input[name="appointment_dates[]"]:checked').length > 0) {
                    errorDiv.remove();
                }
            });
        });
    }

    // Bootstrap標準のモーダル動作を使用
    // カスタムモーダル処理は無効化（Bootstrap 5の標準機能を利用）

    // 確認ダイアログ
    const confirmButtons = document.querySelectorAll('[data-confirm]');
    confirmButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            const message = this.dataset.confirm;
            if (!confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // ローディング表示
    const loadingButtons = document.querySelectorAll('[data-loading]');
    loadingButtons.forEach(button => {
        button.addEventListener('click', function() {
            this.disabled = true;
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>処理中...';
            
            // フォーム送信の場合は5秒後にボタンを有効化（タイムアウト対策）
            setTimeout(() => {
                this.disabled = false;
                this.innerHTML = originalText;
            }, 5000);
        });
    });

    // ツールチップ初期化
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // ポップオーバー初期化
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // スムーススクロール
    const scrollLinks = document.querySelectorAll('a[href^="#"]');
    scrollLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Ajax関数（汎用）
    window.ajaxRequest = function(url, method = 'GET', data = null, successCallback = null, errorCallback = null) {
        const xhr = new XMLHttpRequest();
        xhr.open(method, url, true);
        xhr.setRequestHeader('Content-Type', 'application/json');
        
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                if (xhr.status === 200) {
                    const response = JSON.parse(xhr.responseText);
                    if (successCallback) successCallback(response);
                } else {
                    if (errorCallback) errorCallback(xhr.status, xhr.statusText);
                }
            }
        };
        
        xhr.send(data ? JSON.stringify(data) : null);
    };

    // 成功メッセージ表示
    window.showSuccess = function(message) {
        showAlert(message, 'success');
    };

    // エラーメッセージ表示
    window.showError = function(message) {
        showAlert(message, 'danger');
    };

    // アラート表示（共通関数）
    function showAlert(message, type = 'info') {
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                <i class="fas fa-${getAlertIcon(type)} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        // コンテナがあれば最上部に挿入
        const container = document.querySelector('.container');
        if (container) {
            container.insertAdjacentHTML('afterbegin', alertHtml);
        }
    }

    // アラートタイプに応じたアイコンを取得
    function getAlertIcon(type) {
        const icons = {
            'success': 'check-circle',
            'danger': 'exclamation-circle',
            'warning': 'exclamation-triangle',
            'info': 'info-circle'
        };
        return icons[type] || 'info-circle';
    }

    // 日付フォーマット関数
    window.formatDate = function(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('ja-JP', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        });
    };

    // 時間フォーマット関数
    window.formatTime = function(timeString) {
        const time = new Date(`2000-01-01T${timeString}`);
        return time.toLocaleTimeString('ja-JP', {
            hour: '2-digit',
            minute: '2-digit'
        });
    };

});

// ページ読み込み完了後の処理
window.addEventListener('load', function() {
    // ローディング画面があれば非表示
    const loadingScreen = document.querySelector('.loading-screen');
    if (loadingScreen) {
        loadingScreen.style.display = 'none';
    }

    // フェードインアニメーション
    const fadeElements = document.querySelectorAll('.fade-in');
    fadeElements.forEach((element, index) => {
        setTimeout(() => {
            element.style.opacity = '1';
            element.style.transform = 'translateY(0)';
        }, index * 100);
    });
});