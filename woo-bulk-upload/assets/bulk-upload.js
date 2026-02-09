jQuery(document).ready(function($) {
    let csvData = [];
    let uploadedImages = [];
    let translatedData = [];
    
    // 初始化表格交互功能
    function initTableInteractions() {
        // 简单的悬停提示
        $(document).on('mouseenter', '.product-preview-table td', function() {
            const $cell = $(this);
            
            // 检查是否有翻译对比内容
            const hasTranslation = $cell.find('.translation-comparison').length > 0;
            
            if (hasTranslation) {
                // 翻译对比提示
                const original = $cell.find('.original').text().replace('原文: ', '');
                const translated = $cell.find('.translated').text().replace('译文: ', '');
                const content = `原文: ${original}\n译文: ${translated}`;
                $cell.attr('title', content);
            } else {
                // 普通内容提示
                const fullText = $cell.text().trim();
                if (fullText.length > 20) {
                    $cell.attr('title', fullText);
                }
            }
        });
        
        $(document).on('mouseleave', '.product-preview-table td', function() {
            $(this).removeAttr('title');
        });
    }

    // 更新水印状态显示
    function updateWatermarkStatus() {
        const autoWatermark = $('#auto-watermark').is(':checked');
        const statusText = autoWatermark ? '✅ 已启用' : '❌ 已禁用';
        const statusClass = autoWatermark ? 'enabled' : 'disabled';
        
        // 更新按钮文本
        $('#upload-local-images').html(autoWatermark ? '📤 上传图片 (含水印)' : '📤 上传图片');
        $('#upload-zip').html(autoWatermark ? '📦 上传 ZIP 文件 (含水印)' : '📦 上传 ZIP 文件');
        
        // 如果存在状态显示区域，更新它
        $('.watermark-status-indicator').removeClass('enabled disabled').addClass(statusClass).text('自动水印: ' + statusText);
    }

    // 监听水印选项变化
    $(document).on('change', '#auto-watermark', function() {
        updateWatermarkStatus();
        
        const isEnabled = $(this).is(':checked');
        showMessage(isEnabled ? '✅ 已启用自动水印功能' : '❌ 已禁用自动水印功能', 'info');
    });

    // 页面加载时初始化水印状态
    $(document).ready(function() {
        updateWatermarkStatus();
    });
    

    

    
    // XLSX 文件上传
    $('#upload-xlsx').on('click', function() {
        const fileInput = $('#xlsx-file')[0];
        const file = fileInput.files[0];
        
        if (!file) {
            alert('请选择 XLSX 文件');
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            try {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, { type: 'array' });
                
                // 读取第一个工作表
                const firstSheetName = workbook.SheetNames[0];
                const worksheet = workbook.Sheets[firstSheetName];
                
                // 转换为 JSON 格式
                const jsonData = XLSX.utils.sheet_to_json(worksheet, { header: 1 });
                
                // 解析数据
                csvData = parseXLSXData(jsonData);
                displayProductPreview(csvData);
                
                showMessage('XLSX 文件上传成功！', 'success');
            } catch (error) {
                console.error('XLSX 解析错误:', error);
                alert('XLSX 文件解析失败，请检查文件格式');
            }
        };
        
        reader.readAsArrayBuffer(file);
    });
    

    
    // 从本地上传图片
    $('#upload-local-images').on('click', function() {
        const fileInput = $('#local-images')[0];
        const files = fileInput.files;
        
        if (!files || files.length === 0) {
            alert('请选择图片文件');
            return;
        }
        
        uploadImages(Array.from(files));
    });
    
    // ZIP 文件上传
    $('#upload-zip').on('click', function() {
        const fileInput = $('#zip-file')[0];
        const file = fileInput.files[0];
        
        if (!file) {
            alert('请选择 ZIP 文件');
            return;
        }
        
        uploadZipFile(file);
    });
    
    // 批量添加水印
    $('#batch-watermark').on('click', function() {
        if (!confirm('确定要为所有已上传图片添加双水印吗？此操作不可逆。')) {
            return;
        }
        
        applyWatermarkToAllImages();
    });
    
    // 重置批量水印处理状态
    $('#reset-watermark-batch').on('click', function() {
        if (!confirm('确定要重置批量水印处理状态吗？这将清除当前的处理进度。')) {
            return;
        }
        
        resetWatermarkBatch();
    });

    
    // 创建产品（中文）
    $('#create-products-chinese').on('click', function() {
        if (csvData.length === 0) {
            alert('请先上传 XLSX 文件');
            return;
        }
        
        createProducts('chinese');
    });
    
    // 创建产品（英文）
    $('#create-products-english').on('click', function() {
        if (csvData.length === 0) {
            alert('请先上传 XLSX 文件');
            return;
        }
        
        if (translatedData.length === 0) {
            alert('请先进行翻译后再创建英文产品');
            return;
        }
        
        createProducts('english');
    });
    
    // 下载 XLSX 模板
    $('#download-xlsx-template').on('click', function() {
        downloadXLSXTemplate();
    });
    
    // 测试属性创建
    $('#test-attributes').on('click', function() {
        testAttributes();
    });
    
    // 测试属性项创建
    $('#test-attribute-terms').on('click', function() {
        testAttributeTerms();
    });
    
    // 强制注册分类法
    $('#force-register-taxonomies').on('click', function() {
        forceRegisterTaxonomies();
    });
    

    
    // 翻译产品
    $('#translate-products').on('click', function() {
        if (csvData.length === 0) {
            alert('请先上传 XLSX 文件');
            return;
        }
        
        translateProducts();
    });
    

    
    // 下载翻译后的 XLSX
    $('#download-translated-xlsx').on('click', function() {
        downloadTranslatedXLSX();
    });
    
    // 翻译选项变化时更新高亮
    $('#translate-name, #translate-description, #translate-category, #translate-short-description, #translate-tags, #translate-shelf-life, #translate-storage-method, #translate-country-of-origin').on('change', function() {
        updateTranslationHighlight();
    });
    
    // 预览分类
    $('#preview-categories').on('click', function() {
        if (csvData.length === 0) {
            alert('请先上传 XLSX 文件');
            return;
        }
        
        previewCategories();
    });
    
    // 仅创建分类
    $('#create-categories-only').on('click', function() {
        if (csvData.length === 0) {
            alert('请先上传 XLSX 文件');
            return;
        }
        
        createCategoriesOnly();
    });
    

    
    // 解析 XLSX 数据
    function parseXLSXData(jsonData) {
        const result = [];
        
        // 跳过标题行，从第二行开始
        for (let i = 1; i < jsonData.length; i++) {
            const row = jsonData[i];
            if (row && row.length >= 10) { // 至少需要10列（包含分类列）
                // 新格式：商品编号, 英文品牌, 商品中文品名, 商品英文品名, 产品描述, 商品规格, 长, 宽, 高, 毛重（kg), 保质期, 产品分类, 标签, 存放方式, 原产国
                
                // 解析商品规格中*之前的数据作为净重
                const productSpec = String(row[5] || '');
                let netWeight = '';
                let specName = productSpec;
                
                if (productSpec.includes('*')) {
                    const parts = productSpec.split('*');
                    netWeight = parts[0].trim();
                    specName = productSpec; // 保持完整规格名称
                }
                
                // 构建新的简短描述格式：净重 [*之前数据] + 重量 [毛重kg] + 规格 [商品规格] + 尺寸 [长x宽x高cm]
                const descParts = [];
                
                // 添加净重信息（来自商品规格*之前的数据）
                if (netWeight) {
                    descParts.push('净重: ' + netWeight);
                }
                

                
                // 添加规格信息
                if (specName) {
                    descParts.push('规格: ' + specName);
                }
                
                // 添加尺寸信息（Excel输入毫米，页面显示厘米）
                const lengthMm = parseFloat(row[6] || 0);
                const widthMm = parseFloat(row[7] || 0);
                const heightMm = parseFloat(row[8] || 0);
                
                if (lengthMm && widthMm && heightMm) {
                    // 将毫米转换为厘米（除以10）
                    const lengthCm = (lengthMm / 10).toFixed(1);
                    const widthCm = (widthMm / 10).toFixed(1);
                    const heightCm = (heightMm / 10).toFixed(1);
                    descParts.push('尺寸: ' + lengthCm + 'x' + widthCm + 'x' + heightCm + 'cm');
                }                 // 添加重量信息（来自毛重kg字段）
                const grossWeight = String(row[9] || '');
                if (grossWeight) {
                    descParts.push('重量: ' + grossWeight + 'kg');
                }
                // 使用换行符作为分隔符
                const short_description = descParts.length > 0 ? descParts.join('\n') : '';

                // 自动生成产品图片文件名：商品编码+.png
                const sku = String(row[0] || '');
                const images = sku ? [sku + '.png'] : [];
                
                result.push({
                    sku: sku,                            // 第1列：商品编号
                    brand: String(row[1] || ''),         // 第2列：英文品牌
                    name: String(row[2] || ''),          // 第3列：商品中文品名
                    name_en: String(row[3] || ''),       // 第4列：商品英文品名
                    description: String(row[4] || ''),   // 第5列：产品描述
                    categories: String(row[11] || ''),   // 第12列：产品分类
                    tags: String(row[12] || ''),         // 第13列：标签
                    short_description: short_description, // 新格式的合并信息
                    shelf_life: String(row[10] || ''),   // 第11列：保质期
                    storage_method: String(row[13] || ''), // 第14列：存放方式
                    country_of_origin: String(row[14] || ''), // 第15列：原产国
                    images: images,                      // 自动生成的产品图片文件名
                    stock: '0',                          // 默认库存
                    price: 0,                           // 可以后续添加价格字段
                    // 保存原始数据用于下载翻译文件
                    original_spec: productSpec,          // 原始商品规格
                    original_length: String(row[6] || ''), // 原始长度(mm)
                    original_width: String(row[7] || ''),  // 原始宽度(mm)
                    original_height: String(row[8] || ''), // 原始高度(mm)
                    original_weight: String(row[9] || '')  // 原始毛重(kg)
                });
            }
        }
        
        return result;
    }
    

    
    // 显示产品预览
    function displayProductPreview(products) {
        let html = '<div class="table-toolbar">';
        html += '<div class="table-info">';
        html += '<span class="product-count">共 ' + products.length + ' 个产品</span>';
        html += '<span class="table-tips">💡 提示：鼠标悬停查看完整内容</span>';
        html += '</div>';
        html += '</div>';
        html += '<div class="table-responsive">';
        html += '<table class="wp-list-table widefat fixed striped product-preview-table">';
        html += '<thead><tr>';
        html += '<th>SKU</th>';
        html += '<th>品牌</th>';
        html += '<th>产品中文名称</th>';
        html += '<th>产品英文名称</th>';
        html += '<th>产品描述</th>';
        html += '<th>产品分类</th>';
        html += '<th>标签</th>';
        html += '<th>产品的简短描述</th>';
        html += '<th>保质期</th>';
        html += '<th>存放方式</th>';
        html += '<th>原产国</th>';
        html += '<th>产品图片</th>';
        html += '</tr></thead>';
        html += '<tbody>';
        
        products.forEach(function(product, index) {
            html += '<tr>';
            html += '<td>' + product.sku + '</td>';
            html += '<td class="field-brand">' + (product.brand || '') + '</td>';
            html += '<td class="field-name">' + product.name + '</td>';
            html += '<td class="field-name-en">' + (product.name_en || '') + '</td>';
            html += '<td class="field-description">' + (product.description.length > 30 ? product.description.substring(0, 30) + '...' : product.description) + '</td>';
            html += '<td class="field-category">' + formatCategoriesDisplay(product.categories) + '</td>';
            html += '<td class="field-tags">' + (product.tags || '') + '</td>';
            html += '<td class="field-short-description">' + (product.short_description ? product.short_description.replace(/\n/g, '<br>') : '') + '</td>';
            html += '<td class="field-shelf-life">' + (product.shelf_life || '') + '</td>';
            html += '<td class="field-storage-method">' + (product.storage_method || '') + '</td>';
            html += '<td class="field-country-of-origin">' + (product.country_of_origin || '') + '</td>';
            html += '<td>' + (product.images ? product.images.join(', ') : '') + '</td>';
            html += '</tr>';
        });
        
        html += '</tbody></table>';
        html += '</div>';
        
        $('#product-preview').html(html);
        $('.create-products-buttons').show();
        $('.table-features-info').show();
        $('.translation-section').show();
        $('.category-preview-section').show();
        
        // 初始化高亮显示
        updateTranslationHighlight();
        
        // 初始化表格交互功能
        initTableInteractions();
    }
    
    // 格式化分类显示
    function formatCategoriesDisplay(categoriesString) {
        if (!categoriesString) return '';
        
        // 按逗号分割多个分类
        const categoryGroups = categoriesString.split(',');
        const formattedGroups = categoryGroups.map(function(group) {
            const trimmedGroup = group.trim();
            if (trimmedGroup.includes('>')) {
                // 如果包含层级，显示为面包屑
                const parts = trimmedGroup.split('>').map(s => s.trim());
                return '<span class="category-breadcrumb">' + parts.join(' <span class="separator">›</span> ') + '</span>';
            } else {
                // 单个分类
                return '<span class="category-single">' + trimmedGroup + '</span>';
            }
        });
        
        return formattedGroups.join('<br>');
    }
    
    // 上传图片
    // 上传图片 - 改进版本，支持批量处理和详细进度
    function uploadImages(files) {
        if (!files || files.length === 0) {
            showMessage('没有选择文件', 'warning');
            return;
        }

        // 检查文件大小和类型
        const maxFileSize = 10 * 1024 * 1024; // 10MB
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        const validFiles = [];
        const invalidFiles = [];

        files.forEach(function(file) {
            if (file.size > maxFileSize) {
                invalidFiles.push(file.name + ' (文件过大: ' + Math.round(file.size / 1024 / 1024) + 'MB)');
            } else if (!allowedTypes.includes(file.type)) {
                invalidFiles.push(file.name + ' (不支持的文件类型: ' + file.type + ')');
            } else {
                validFiles.push(file);
            }
        });

        if (invalidFiles.length > 0) {
            alert('以下文件无法上传:\n' + invalidFiles.join('\n') + '\n\n将继续上传其他有效文件。');
        }

        if (validFiles.length === 0) {
            showMessage('没有有效的图片文件可上传', 'error');
            return;
        }

        // 批量上传处理
        const batchSize = 5; // 每批上传5个文件
        let currentBatch = 0;
        let totalUploaded = 0;
        let totalFailed = 0;
        const allUploadedImages = [];

        showBatchUploadProgress(validFiles.length);

        function uploadBatch() {
            const startIndex = currentBatch * batchSize;
            const endIndex = Math.min(startIndex + batchSize, validFiles.length);
            const batchFiles = validFiles.slice(startIndex, endIndex);

            if (batchFiles.length === 0) {
                // 所有批次完成
                hideBatchUploadProgress();
                displayBatchUploadResults(allUploadedImages, totalUploaded, totalFailed, validFiles.length);
                return;
            }

            const formData = new FormData();
            const autoWatermark = $('#auto-watermark').is(':checked');
            const overwrite = true; // 默认覆盖模式

            batchFiles.forEach(function(file, index) {
                formData.append('images[' + index + ']', file);
            });

            formData.append('action', 'upload_product_images');
            formData.append('nonce', woo_bulk_ajax.nonce);
            formData.append('auto_watermark', autoWatermark ? 'true' : 'false');
            formData.append('overwrite', overwrite ? 'true' : 'false');
            formData.append('batch_info', JSON.stringify({
                current: currentBatch + 1,
                total: Math.ceil(validFiles.length / batchSize),
                files_in_batch: batchFiles.length
            }));

            updateBatchUploadProgress(
                currentBatch + 1,
                Math.ceil(validFiles.length / batchSize),
                startIndex,
                endIndex,
                validFiles.length,
                '正在上传第 ' + (currentBatch + 1) + ' 批图片...'
            );

            $.ajax({
                url: woo_bulk_ajax.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                timeout: 120000, // 2分钟超时
                xhr: function() {
                    var xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener("progress", function(evt) {
                        if (evt.lengthComputable) {
                            var batchPercent = Math.round((evt.loaded / evt.total) * 100);
                            var overallPercent = Math.round(((startIndex + (batchFiles.length * evt.loaded / evt.total)) / validFiles.length) * 100);
                            updateBatchUploadProgress(
                                currentBatch + 1,
                                Math.ceil(validFiles.length / batchSize),
                                startIndex,
                                endIndex,
                                validFiles.length,
                                '上传中... 批次进度: ' + batchPercent + '%, 总进度: ' + overallPercent + '%'
                            );
                        }
                    }, false);
                    return xhr;
                },
                success: function(response) {
                    if (response.success && response.data) {
                        totalUploaded += response.data.length;
                        allUploadedImages.push(...response.data);
                        
                        console.log('批次 ' + (currentBatch + 1) + ' 上传成功: ' + response.data.length + ' 个文件');
                    } else {
                        totalFailed += batchFiles.length;
                        console.error('批次 ' + (currentBatch + 1) + ' 上传失败:', response);
                    }

                    // 继续下一批，添加延迟避免服务器压力
                    currentBatch++;
                    setTimeout(uploadBatch, 1000);
                },
                error: function(xhr, status, error) {
                    totalFailed += batchFiles.length;
                    console.error('批次 ' + (currentBatch + 1) + ' 上传错误:', status, error);
                    
                    // 继续下一批
                    currentBatch++;
                    setTimeout(uploadBatch, 2000);
                }
            });
        }

        // 开始上传第一批
        uploadBatch();
    }
    
    // 创建产品
    function createProducts(language) {
        language = language || 'chinese';
        
        let productsData = language === 'english' ? translatedData : csvData;
        const languageLabel = language === 'english' ? '英文' : '中文';
        
        // 深拷贝产品数据，避免修改原始数据
        productsData = JSON.parse(JSON.stringify(productsData));
        
        // 处理产品数据，优先使用英文产品名称
        productsData.forEach(function(product) {
            // 如果存在英文产品名称且不为空，则优先使用它
            if (product.name_en && product.name_en.trim()) {
                product.name = product.name_en;
            }
        });
        
        showProgress();
        
        $.ajax({
            url: woo_bulk_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'bulk_upload_products',
                products: JSON.stringify(productsData),
                language: language,
                nonce: woo_bulk_ajax.nonce
            },
            success: function(response) {
                hideProgress();
                
                if (response.success) {
                    displayResults(response.data, languageLabel);
                } else {
                    alert(languageLabel + '产品创建失败');
                }
            },
            error: function() {
                hideProgress();
                alert(languageLabel + '产品创建过程中发生错误');
            }
        });
    }
    
    // 显示结果
    function displayResults(data, languageLabel) {
        languageLabel = languageLabel || '中文';
        
        // 检查是否有分类信息（新的数据结构）
        const results = data.products || data;
        const hasCategories = data.categories_created !== undefined;
        
        let html = '<div class="upload-results">';
        html += '<h3>' + languageLabel + '产品批量上传结果</h3>';
        
        // 显示分类创建信息
        if (hasCategories) {
            html += '<div class="category-creation-summary">';
            html += '<h4>📁 分类创建摘要</h4>';
            html += '<div class="category-summary-stats">';
            html += '<span class="category-stat">✅ 成功创建 ' + data.categories_created + ' 个分类</span>';
            if (data.categories_failed > 0) {
                html += '<span class="category-stat error">❌ 创建失败 ' + data.categories_failed + ' 个分类</span>';
            }
            html += '</div>';
            
            if (data.category_list && data.category_list.length > 0) {
                html += '<div class="created-categories-list">';
                html += '<strong>已创建的分类：</strong>';
                html += '<div class="category-tags">';
                data.category_list.forEach(function(category) {
                    html += '<span class="category-tag">' + category + '</span>';
                });
                html += '</div>';
                html += '</div>';
            }
            
            if (data.failed_categories && data.failed_categories.length > 0) {
                html += '<div class="failed-categories-list">';
                html += '<strong>创建失败的分类：</strong>';
                html += '<div class="category-tags">';
                data.failed_categories.forEach(function(category) {
                    html += '<span class="category-tag error">' + category + '</span>';
                });
                html += '</div>';
                html += '</div>';
            }
            
            html += '</div>';
        }
        
        let successCount = 0;
        let failCount = 0;
        
        html += '<table class="wp-list-table widefat fixed striped">';
        html += '<thead><tr><th>产品名称</th><th>状态</th><th>消息</th><th>语言</th></tr></thead>';
        html += '<tbody>';
        
        results.forEach(function(result) {
            html += '<tr class="' + (result.success ? 'success' : 'error') + '">';
            html += '<td>' + result.name + '</td>';
            html += '<td>' + (result.success ? '成功' : '失败') + '</td>';
            html += '<td>' + result.message + '</td>';
            html += '<td>' + languageLabel + '</td>';
            html += '</tr>';
            
            if (result.success) {
                successCount++;
            } else {
                failCount++;
            }
        });
        
        html += '</tbody></table>';
        
        html += '<div class="summary">';
        html += '<p><strong>总计:</strong> ' + results.length + ' 个' + languageLabel + '产品</p>';
        html += '<p><strong>成功:</strong> ' + successCount + ' 个</p>';
        html += '<p><strong>失败:</strong> ' + failCount + ' 个</p>';
        if (hasCategories) {
            html += '<p><strong>分类:</strong> 创建了 ' + data.categories_created + ' 个新分类</p>';
        }
        html += '</div>';
        
        html += '</div>';
        
        $('#upload-results').html(html);
    }
    
    // 显示进度
    function showProgress() {
        $('#upload-progress').show();
        $('.progress-fill').css('width', '0%');
        $('.progress-text').text('0%');
        
        // 模拟进度
        let progress = 0;
        const interval = setInterval(function() {
            progress += Math.random() * 10;
            if (progress > 90) progress = 90;
            
            $('.progress-fill').css('width', progress + '%');
            $('.progress-text').text(Math.round(progress) + '%');
        }, 200);
        
        // 保存 interval ID 以便后续清除
        $('#upload-progress').data('interval', interval);
    }
    
    // 隐藏进度
    function hideProgress() {
        const interval = $('#upload-progress').data('interval');
        if (interval) {
            clearInterval(interval);
        }
        
        $('.progress-fill').css('width', '100%');
        $('.progress-text').text('100%');
        
        setTimeout(function() {
            $('#upload-progress').hide();
        }, 500);
    }

    // 显示批量上传进度
    function showBatchUploadProgress(totalFiles) {
        const progressHtml = `
            <div id="batch-upload-progress" class="batch-upload-progress">
                <h4>📤 批量上传进行中...</h4>
                <div class="progress-container">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 0%"></div>
                    </div>
                    <div class="progress-details">
                        <div class="progress-text">准备上传 ${totalFiles} 个文件...</div>
                        <div class="progress-stats">
                            <span class="stat-item">📁 当前批次: <span class="current-batch">1</span>/<span class="total-batches">-</span></span>
                            <span class="stat-item">📊 文件进度: <span class="file-progress">0</span>/${totalFiles}</span>
                            <span class="stat-item">✅ 成功: <span class="success-count">0</span></span>
                            <span class="stat-item">❌ 失败: <span class="failed-count">0</span></span>
                        </div>
                    </div>
                </div>
                <div class="progress-tips">
                    <small>💡 提示: 正在分批上传图片，每批最多5个文件。请保持页面打开直到完成。</small>
                </div>
            </div>
        `;
        $('#upload-results').html(progressHtml);
    }

    // 更新批量上传进度
    function updateBatchUploadProgress(currentBatch, totalBatches, startIndex, endIndex, totalFiles, message) {
        const overallPercent = Math.round((endIndex / totalFiles) * 100);
        
        $('#batch-upload-progress .progress-fill').css('width', overallPercent + '%');
        $('#batch-upload-progress .progress-text').text(message);
        $('#batch-upload-progress .current-batch').text(currentBatch);
        $('#batch-upload-progress .total-batches').text(totalBatches);
        $('#batch-upload-progress .file-progress').text(endIndex);
    }

    // 隐藏批量上传进度
    function hideBatchUploadProgress() {
        setTimeout(function() {
            $('#batch-upload-progress').fadeOut(500);
        }, 1000);
    }

    // 显示批量上传结果
    function displayBatchUploadResults(uploadedImages, totalUploaded, totalFailed, totalFiles) {
        let html = '<div class="batch-upload-results">';
        html += '<h4>📤 批量上传完成</h4>';
        
        // 统计信息
        html += '<div class="upload-summary">';
        html += '<div class="summary-stats">';
        html += '<div class="stat-card success"><span class="stat-number">' + totalUploaded + '</span><span class="stat-label">上传成功</span></div>';
        if (totalFailed > 0) {
            html += '<div class="stat-card error"><span class="stat-number">' + totalFailed + '</span><span class="stat-label">上传失败</span></div>';
        }
        html += '<div class="stat-card total"><span class="stat-number">' + totalFiles + '</span><span class="stat-label">总文件数</span></div>';
        html += '</div>';
        html += '</div>';

        if (uploadedImages.length > 0) {
            // 显示水印和覆盖统计
            const watermarkedCount = uploadedImages.filter(img => img.watermarked).length;
            const overwrittenCount = uploadedImages.filter(img => img.overwritten).length;
            const autoWatermarkEnabled = $('#auto-watermark').is(':checked');
            
            if (watermarkedCount > 0 || overwrittenCount > 0 || autoWatermarkEnabled) {
                html += '<div class="upload-features">';
                if (autoWatermarkEnabled) {
                    html += '<p class="feature-status watermark-enabled">🎨 自动水印: 已启用</p>';
                }
                if (watermarkedCount > 0) {
                    html += '<p class="feature-status watermark">✅ 已添加水印: ' + watermarkedCount + ' 张</p>';
                }
                if (overwrittenCount > 0) {
                    html += '<p class="feature-status overwrite">🔄 已覆盖原图: ' + overwrittenCount + ' 张</p>';
                }
                if (autoWatermarkEnabled && watermarkedCount === 0) {
                    html += '<p class="feature-status watermark-skipped">⚠️ 部分图片可能跳过了水印处理</p>';
                }
                html += '</div>';
            }

            // 按文件夹分组显示（如果有的话）
            const groupedImages = {};
            uploadedImages.forEach(function(image) {
                const folder = image.folder || '根目录';
                if (!groupedImages[folder]) {
                    groupedImages[folder] = [];
                }
                groupedImages[folder].push(image);
            });

            Object.keys(groupedImages).forEach(function(folder) {
                if (Object.keys(groupedImages).length > 1) {
                    html += '<div class="folder-group">';
                    html += '<h5>📁 ' + folder + ' (' + groupedImages[folder].length + ' 张)</h5>';
                }
                
                html += '<div class="uploaded-images-grid">';
                groupedImages[folder].forEach(function(image) {
                    html += '<div class="image-item">';
                    html += '<img src="' + image.url + '" alt="' + image.filename + '" loading="lazy">';
                    html += '<div class="image-info">';
                    html += '<p class="image-name">' + image.filename + '</p>';
                    html += '<div class="image-badges">';
                    if (image.overwritten) {
                        html += '<span class="badge overwrite">已覆盖</span>';
                    }
                    if (image.watermarked) {
                        html += '<span class="badge watermark">已加水印</span>';
                    }
                    html += '</div>';
                    html += '</div>';
                    html += '</div>';
                });
                html += '</div>';
                
                if (Object.keys(groupedImages).length > 1) {
                    html += '</div>';
                }
            });
        }

        html += '</div>';
        
        setTimeout(function() {
            $('#upload-results').html(html);
        }, 1500);

        // 显示完成消息
        const successMsg = totalFailed > 0 
            ? `批量上传完成！成功: ${totalUploaded}, 失败: ${totalFailed}` 
            : `批量上传完成！成功上传 ${totalUploaded} 张图片`;
        showMessage(successMsg, totalFailed > 0 ? 'warning' : 'success');
    }
    
    // 上传 ZIP 文件
    // 上传 ZIP 文件 - 改进版本，支持覆盖原图和详细进度
    function uploadZipFile(file) {
        if (!file) {
            showMessage('请选择ZIP文件', 'warning');
            return;
        }

        // 检查文件大小（最大100MB）
        const maxFileSize = 100 * 1024 * 1024;
        if (file.size > maxFileSize) {
            showMessage('ZIP文件过大，最大支持100MB', 'error');
            return;
        }

        const formData = new FormData();
        const autoWatermark = $('#auto-watermark').is(':checked');
        const overwrite = true; // 默认覆盖模式
        
        formData.append('zip_file', file);
        formData.append('action', 'upload_zip_images');
        formData.append('nonce', woo_bulk_ajax.nonce);
        formData.append('auto_watermark', autoWatermark ? 'true' : 'false');
        formData.append('overwrite', overwrite ? 'true' : 'false');
        
        showZipUploadProgress(file.name, file.size);
        
        $.ajax({
            url: woo_bulk_ajax.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            timeout: 300000, // 5分钟超时
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener("progress", function(evt) {
                    if (evt.lengthComputable) {
                        var percentComplete = Math.round((evt.loaded / evt.total) * 100);
                        updateZipUploadProgress(percentComplete, '上传ZIP文件... ' + percentComplete + '%');
                    }
                }, false);
                return xhr;
            },
            success: function(response) {
                hideZipUploadProgress();
                
                if (response.success && response.data) {
                    uploadedImages = uploadedImages.concat(response.data);
                    displayZipUploadResults(response.data, file.name);
                    
                    const successMsg = `ZIP文件上传完成！成功处理 ${response.data.length} 张图片`;
                    showMessage(successMsg, 'success');
                } else {
                    const errorMsg = response.data || '未知错误';
                    console.error('ZIP上传失败:', response);
                    showMessage('ZIP文件上传失败: ' + errorMsg, 'error');
                }
            },
            error: function(xhr, status, error) {
                hideZipUploadProgress();
                console.error('ZIP上传AJAX错误:', xhr, status, error);
                
                let errorMsg = 'ZIP文件上传失败: ';
                if (status === 'timeout') {
                    errorMsg += '上传超时，请检查文件大小或网络连接';
                } else if (status === 'error') {
                    errorMsg += '网络连接错误';
                } else {
                    errorMsg += error;
                }
                
                showMessage(errorMsg, 'error');
            }
        });
    }

    // 显示ZIP上传进度
    function showZipUploadProgress(fileName, fileSize) {
        const fileSizeFormatted = formatFileSize(fileSize);
        const progressHtml = `
            <div id="zip-upload-progress" class="zip-upload-progress">
                <h4>📦 ZIP文件上传中...</h4>
                <div class="zip-info">
                    <p><strong>文件名:</strong> ${fileName}</p>
                    <p><strong>文件大小:</strong> ${fileSizeFormatted}</p>
                </div>
                <div class="progress-container">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 0%"></div>
                    </div>
                    <div class="progress-text">准备上传...</div>
                </div>
                <div class="progress-tips">
                    <small>💡 提示: 正在上传ZIP文件，上传完成后将自动解压并处理图片。</small>
                </div>
            </div>
        `;
        $('#upload-results').html(progressHtml);
    }

    // 更新ZIP上传进度
    function updateZipUploadProgress(percent, message) {
        $('#zip-upload-progress .progress-fill').css('width', percent + '%');
        $('#zip-upload-progress .progress-text').text(message);
    }

    // 隐藏ZIP上传进度
    function hideZipUploadProgress() {
        setTimeout(function() {
            $('#zip-upload-progress').fadeOut(500);
        }, 1000);
    }

    // 格式化文件大小
    function formatFileSize(bytes) {
        if (bytes >= 1048576) {
            return (bytes / 1048576).toFixed(2) + ' MB';
        } else if (bytes >= 1024) {
            return (bytes / 1024).toFixed(2) + ' KB';
        } else {
            return bytes + ' B';
        }
    }
    
    // 显示 ZIP 上传结果
    // 显示 ZIP 上传结果 - 改进版本
    function displayZipUploadResults(images, fileName) {
        let html = '<div class="zip-upload-results">';
        html += '<h4>📦 ZIP文件处理完成</h4>';
        
        if (fileName) {
            html += '<p class="zip-file-info"><strong>文件:</strong> ' + fileName + '</p>';
        }
        
        // 统计信息
        const watermarkedCount = images.filter(img => img.watermarked).length;
        const overwrittenCount = images.filter(img => img.overwritten).length;
        
        html += '<div class="zip-summary">';
        html += '<div class="summary-stats">';
        html += '<div class="stat-card success"><span class="stat-number">' + images.length + '</span><span class="stat-label">图片总数</span></div>';
        if (watermarkedCount > 0) {
            html += '<div class="stat-card watermark"><span class="stat-number">' + watermarkedCount + '</span><span class="stat-label">已加水印</span></div>';
        }
        if (overwrittenCount > 0) {
            html += '<div class="stat-card overwrite"><span class="stat-number">' + overwrittenCount + '</span><span class="stat-label">已覆盖</span></div>';
        }
        html += '</div>';
        html += '</div>';
        
        if (images.length > 0) {
            // 按文件夹分组显示
            const groupedImages = {};
            images.forEach(function(image) {
                const folder = image.folder || '根目录';
                if (!groupedImages[folder]) {
                    groupedImages[folder] = [];
                }
                groupedImages[folder].push(image);
            });
            
            Object.keys(groupedImages).forEach(function(folder) {
                html += '<div class="folder-group">';
                html += '<h5>📁 ' + folder + ' (' + groupedImages[folder].length + ' 张)</h5>';
                html += '<div class="uploaded-images-grid">';
                
                groupedImages[folder].forEach(function(image) {
                    html += '<div class="image-item">';
                    html += '<img src="' + image.url + '" alt="' + image.filename + '" loading="lazy">';
                    html += '<div class="image-info">';
                    html += '<p class="image-name">' + image.filename + '</p>';
                    html += '<div class="image-badges">';
                    if (image.overwritten) {
                        html += '<span class="badge overwrite">已覆盖</span>';
                    }
                    if (image.watermarked) {
                        html += '<span class="badge watermark">已加水印</span>';
                    }
                    html += '</div>';
                    if (image.folder && image.path) {
                        html += '<small class="image-path">路径: ' + image.path + '</small>';
                    }
                    html += '</div>';
                    html += '</div>';
                });
                
                html += '</div></div>';
            });
        }
        
        html += '</div>';
        
        setTimeout(function() {
            $('#upload-results').html(html);
        }, 1500);
    }
    

    
    // 翻译产品数据
    function translateProducts() {
        const translateName = $('#translate-name').is(':checked');
        const translateDescription = $('#translate-description').is(':checked');
        const translateCategory = $('#translate-category').is(':checked');
        const translateTags = $('#translate-tags').is(':checked');
        const translateShortDescription = $('#translate-short-description').is(':checked');
        const translateShelfLife = $('#translate-shelf-life').is(':checked');
        const translateStorageMethod = $('#translate-storage-method').is(':checked');
        const translateCountryOfOrigin = $('#translate-country-of-origin').is(':checked');
        const service = $('#translation-service').val();
        
        if (!translateName && !translateDescription && !translateCategory && !translateTags && !translateShortDescription && !translateShelfLife && !translateStorageMethod && !translateCountryOfOrigin) {
            alert('请至少选择一个翻译选项');
            return;
        }
        
        translatedData = JSON.parse(JSON.stringify(csvData)); // 深拷贝
        
        showTranslationProgress();
        
        let totalTasks = 0;
        let completedTasks = 0;
        
        // 计算总任务数
        csvData.forEach(function(product) {
            if (translateName && product.name) totalTasks++;
            if (translateDescription && product.description) totalTasks++;
            if (translateCategory && product.categories) totalTasks++;
            if (translateTags && product.tags) totalTasks++;
            if (translateShortDescription && product.short_description) totalTasks++;
            if (translateShelfLife && product.shelf_life) totalTasks++;
            if (translateStorageMethod && product.storage_method) totalTasks++;
            if (translateCountryOfOrigin && product.country_of_origin) totalTasks++;
        });
        
        if (totalTasks === 0) {
            hideTranslationProgress();
            alert('没有需要翻译的内容');
            return;
        }
        
        // 创建翻译任务队列
        const translationQueue = [];
        
        csvData.forEach(function(product, index) {
            if (translateName && product.name && !product.name_en.trim()) {
                translationQueue.push({
                    type: 'name',
                    index: index,
                    text: product.name
                });
            }
            
            if (translateDescription && product.description) {
                translationQueue.push({
                    type: 'description',
                    index: index,
                    text: product.description,
                    productName: product.name,  // 添加产品名称用于特殊处理
                    productNameEn: product.name_en  // 添加产品英文名称用于特殊处理
                });
            }
            
            if (translateCategory && product.categories) {
                translationQueue.push({
                    type: 'categories',
                    index: index,
                    text: product.categories
                });
            }
            
            if (translateTags && product.tags) {
                translationQueue.push({
                    type: 'tags',
                    index: index,
                    text: product.tags
                });
            }
            
            if (translateShortDescription && product.short_description) {
                translationQueue.push({
                    type: 'short_description',
                    index: index,
                    text: product.short_description
                });
            }
            
            if (translateShelfLife && product.shelf_life) {
                translationQueue.push({
                    type: 'shelf_life',
                    index: index,
                    text: product.shelf_life
                });
            }
            
            if (translateStorageMethod && product.storage_method) {
                translationQueue.push({
                    type: 'storage_method',
                    index: index,
                    text: product.storage_method
                });
            }
            
            if (translateCountryOfOrigin && product.country_of_origin) {
                translationQueue.push({
                    type: 'country_of_origin',
                    index: index,
                    text: product.country_of_origin
                });
            }
        });
        
        // 顺序处理翻译任务，避免并发限制
        processTranslationQueue(translationQueue, service, 0, totalTasks, function() {
            hideTranslationProgress();
            displayTranslatedPreview();
            $('.download-translated-files').show();
            $('#create-products-english').show();
            alert('翻译完成！现在可以创建英文产品了。');
        });
    }
    
    // 处理翻译队列 - 支持批量翻译
    function processTranslationQueue(queue, service, completedCount, totalCount, onComplete) {
        if (queue.length === 0) {
            onComplete();
            return;
        }
        
        // 每次处理10个任务（可根据API限制调整）
        const batchSize = 10;
        const batchTasks = queue.splice(0, batchSize);
        const delay = Math.random() * 1000 + 1000; // 批量翻译的延迟：1000-2000ms
        
        console.log(`翻译进度: ${completedCount + 1}-${Math.min(completedCount + batchSize, totalCount)}/${totalCount} - 批量翻译${batchTasks.length}个任务`);
        
        setTimeout(function() {
            translateBatchWithRetry(batchTasks, service, 3).then(function(results) {
                // 处理批量翻译结果
                let successCount = 0;
                let failureCount = 0;
                
                results.forEach(function(result, index) {
                    const task = batchTasks[index];
                    
                    if (result.success) {
                        // 更新翻译数据
                        translatedData[task.index][task.type] = result.translated;
                        
                        // 如果是产品名称翻译，检查是否已有用户提供的英文名称
                        if (task.type === 'name') {
                            // 获取原始数据中的英文名称
                            const originalNameEn = csvData[task.index]['name_en'] || '';
                            // 如果用户没有提供英文名称，才使用翻译结果作为英文名称
                            if (!originalNameEn.trim()) {
                                translatedData[task.index]['name_en'] = result.translated;
                            }
                        }
                        
                        successCount++;
                        console.log(`翻译成功: ${task.type} - ${result.translated.substring(0, 30)}...`);
                    } else {
                        failureCount++;
                        console.error(`翻译失败: ${task.type} - ${task.text.substring(0, 30)}...`);
                    }
                });
                
                console.log(`批量翻译完成: ${successCount}成功, ${failureCount}失败`);
                
                // 更新进度
                const newCompletedCount = completedCount + batchTasks.length;
                updateTranslationProgress(newCompletedCount, totalCount);
                
                // 继续处理下一个批次
                processTranslationQueue(queue, service, newCompletedCount, totalCount, onComplete);
                
            }).catch(function(error) {
                console.error('批量翻译错误:', error);
                
                // 即使失败也继续处理下一个批次
                const newCompletedCount = completedCount + batchTasks.length;
                updateTranslationProgress(newCompletedCount, totalCount);
                processTranslationQueue(queue, service, newCompletedCount, totalCount, onComplete);
            });
        }, delay);
    }
    
    // 带重试机制的翻译函数
    function translateTextWithRetry(text, service, maxRetries, fieldType, productName, productNameEn) {
        return new Promise(function(resolve, reject) {
            function attemptTranslation(retryCount) {
                translateText(text, service, fieldType, productName, productNameEn).then(function(result) {
                    resolve(result);
                }).catch(function(error) {
                    if (retryCount < maxRetries) {
                        // 指数退避加抖动策略：2^n * 1000ms + 随机抖动
                        const baseDelay = Math.pow(2, retryCount) * 1000;
                        const jitter = Math.random() * 500;
                        const delay = baseDelay + jitter;
                        console.log(`翻译失败，${Math.round(delay)}ms后重试 (${retryCount + 1}/${maxRetries}): ${text.substring(0, 30)}...`);
                        setTimeout(function() {
                            attemptTranslation(retryCount + 1);
                        }, delay); // 重试延迟：1.0-1.5s, 2.0-2.5s, 4.0-4.5s
                    } else {
                        console.error(`翻译最终失败，已重试${maxRetries}次: ${text.substring(0, 30)}...`);
                        reject(error);
                    }
                });
            }
            
            attemptTranslation(0);
        });
    }
    
    // 翻译单个文本
    function translateText(text, service, fieldType, productName, productNameEn) {
        return new Promise(function(resolve, reject) {
            var ajaxData = {
                action: 'translate_text',
                text: text,
                service: service,
                from_lang: 'zh',
                to_lang: 'en',
                nonce: woo_bulk_ajax.nonce
            };
            
            // 如果是产品描述字段，添加额外参数
            if (fieldType === 'description' && productName) {
                ajaxData.field_type = fieldType;
                ajaxData.product_name = productName;
                ajaxData.product_name_en = productNameEn || '';
            }
            
            $.ajax({
                url: woo_bulk_ajax.ajax_url,
                type: 'POST',
                data: ajaxData,
                dataType: 'json',
                contentType: 'application/x-www-form-urlencoded; charset=UTF-8',
                success: function(response) {
                    resolve(response);
                },
                error: function(xhr, status, error) {
                    console.error('翻译请求失败:', error);
                    reject('翻译请求失败: ' + error);
                }
            });
        });
    }
    
    // 批量翻译文本
    function translateBatch(batchTasks, service) {
        return new Promise(function(resolve, reject) {
            // 准备批量翻译的数据
            const texts = batchTasks.map(function(task) {
                return {
                    text: task.text,
                    field_type: task.type,
                    product_name: task.productName || '',
                    product_name_en: task.productNameEn || ''
                };
            });
            
            var ajaxData = {
                action: 'translate_text',
                texts: JSON.stringify(texts),
                service: service,
                from_lang: 'zh',
                to_lang: 'en',
                nonce: woo_bulk_ajax.nonce
            };
            
            $.ajax({
                url: woo_bulk_ajax.ajax_url,
                type: 'POST',
                data: ajaxData,
                dataType: 'json',
                contentType: 'application/x-www-form-urlencoded; charset=UTF-8',
                success: function(response) {
                    if (response.success && response.data && response.data.type === 'batch') {
                        // 批量翻译成功
                        resolve(response.data.results);
                    } else {
                        // 处理单个翻译响应（向后兼容）
                        resolve([{
                            index: 0,
                            success: response.success,
                            translated: response.success ? response.data.translated : '',
                            error: response.success ? '' : '翻译失败'
                        }]);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('批量翻译请求失败:', error);
                    // 为每个任务返回失败结果
                    const results = batchTasks.map(function() {
                        return {
                            index: 0,
                            success: false,
                            translated: '',
                            error: '翻译请求失败: ' + error
                        };
                    });
                    resolve(results); // 即使失败也返回结果数组，以便继续处理
                }
            });
        });
    }
    
    // 带重试机制的批量翻译函数
    function translateBatchWithRetry(batchTasks, service, maxRetries) {
        return new Promise(function(resolve, reject) {
            function attemptTranslation(retryCount) {
                translateBatch(batchTasks, service).then(function(results) {
                    // 检查是否所有翻译都成功
                    const allSuccess = results.every(function(result) {
                        return result.success;
                    });
                    
                    if (allSuccess || retryCount >= maxRetries) {
                        // 如果全部成功或者达到最大重试次数，返回结果
                        resolve(results);
                    } else {
                        // 有部分失败，重试整个批次
                        const baseDelay = Math.pow(2, retryCount) * 1000;
                        const jitter = Math.random() * 500;
                        const delay = baseDelay + jitter;
                        
                        console.log(`批量翻译部分失败，${Math.round(delay)}ms后重试 (${retryCount + 1}/${maxRetries})`);
                        
                        setTimeout(function() {
                            attemptTranslation(retryCount + 1);
                        }, delay);
                    }
                }).catch(function(error) {
                    if (retryCount < maxRetries) {
                        // 翻译请求失败，重试
                        const baseDelay = Math.pow(2, retryCount) * 1000;
                        const jitter = Math.random() * 500;
                        const delay = baseDelay + jitter;
                        
                        console.log(`批量翻译请求失败，${Math.round(delay)}ms后重试 (${retryCount + 1}/${maxRetries})`);
                        
                        setTimeout(function() {
                            attemptTranslation(retryCount + 1);
                        }, delay);
                    } else {
                        console.error(`批量翻译最终失败，已重试${maxRetries}次`);
                        // 为每个任务返回失败结果
                        const results = batchTasks.map(function() {
                            return {
                                index: 0,
                                success: false,
                                translated: '',
                                error: '翻译失败'
                            };
                        });
                        resolve(results); // 即使最终失败也返回结果数组
                    }
                });
            }
            
            attemptTranslation(0);
        });
    }
    
    // 显示翻译后的预览
    function displayTranslatedPreview() {
        const translateName = $('#translate-name').is(':checked');
        const translateDescription = $('#translate-description').is(':checked');
        const translateCategory = $('#translate-category').is(':checked');
        const translateTags = $('#translate-tags').is(':checked');
        const translateShortDescription = $('#translate-short-description').is(':checked');
        const translateShelfLife = $('#translate-shelf-life').is(':checked');
        const translateStorageMethod = $('#translate-storage-method').is(':checked');
        const translateCountryOfOrigin = $('#translate-country-of-origin').is(':checked');
        
        let html = '<div class="translation-success-banner">';
        html += '<h4>🎉 翻译完成！以下是翻译结果预览</h4>';
        html += '<p>绿色文字表示已翻译的内容，灰色文字表示原始内容</p>';
        html += '</div>';
        
        html += '<div class="table-toolbar">';
        html += '<div class="table-info">';
        html += '<span class="product-count">共 ' + translatedData.length + ' 个产品 (已翻译)</span>';
        html += '<span class="table-tips">💡 提示：鼠标悬停查看完整内容和翻译对比</span>';
        html += '</div>';
        html += '</div>';
        html += '<div class="table-responsive">';
        html += '<table class="wp-list-table widefat fixed striped translated-preview product-preview-table">';
        html += '<thead><tr>';
        html += '<th>SKU</th>';
        html += '<th>品牌</th>';
        html += '<th' + (translateName ? ' class="header-translate"' : '') + '>产品中文名称</th>';
        html += '<th>产品英文名称</th>';
        html += '<th' + (translateDescription ? ' class="header-translate"' : '') + '>产品描述</th>';
        html += '<th' + (translateCategory ? ' class="header-translate"' : '') + '>产品分类</th>';
        html += '<th' + (translateTags ? ' class="header-translate"' : '') + '>标签</th>';
        html += '<th' + (translateShortDescription ? ' class="header-translate"' : '') + '>产品的简短描述</th>';
        html += '<th' + (translateShelfLife ? ' class="header-translate"' : '') + '>保质期</th>';
        html += '<th' + (translateStorageMethod ? ' class="header-translate"' : '') + '>存放方式</th>';
        html += '<th' + (translateCountryOfOrigin ? ' class="header-translate"' : '') + '>原产国</th>';
        html += '<th>产品图片</th>';
        html += '</tr></thead>';
        html += '<tbody>';
        
        translatedData.forEach(function(product, index) {
            const original = csvData[index];
            html += '<tr>';
            
            html += '<td>' + product.sku + '</td>';
            
            // 品牌（不翻译，保持英文）
            html += '<td class="field-brand">' + (product.brand || '') + '</td>';
            
            // 产品中文名称
            html += '<td class="field-name ' + (translateName ? 'highlight-translate' : '') + '">';
            if (translateName && product.name !== original.name) {
                html += '<div class="translation-comparison">';
                html += '<div class="original">原文: ' + original.name + '</div>';
                html += '<div class="translated">译文: ' + product.name + '</div>';
                html += '</div>';
            } else {
                html += product.name;
            }
            html += '</td>';
            
            // 产品英文名称
            html += '<td class="field-name-en">';
            html += product.name_en || '';
            html += '</td>';
            
            // 描述
            html += '<td class="field-description ' + (translateDescription ? 'highlight-translate' : '') + '">';
            if (translateDescription && product.description !== original.description) {
                html += '<div class="translation-comparison">';
                html += '<div class="original">原文: ' + (original.description.length > 30 ? original.description.substring(0, 30) + '...' : original.description) + '</div>';
                html += '<div class="translated">译文: ' + (product.description.length > 30 ? product.description.substring(0, 30) + '...' : product.description) + '</div>';
                html += '</div>';
            } else {
                html += (product.description.length > 30 ? product.description.substring(0, 30) + '...' : product.description);
            }
            html += '</td>';
            
            // 分类
            html += '<td class="field-category ' + (translateCategory ? 'highlight-translate' : '') + '">';
            if (translateCategory && product.categories !== original.categories) {
                html += '<div class="translation-comparison">';
                html += '<div class="original">原文: ' + formatCategoriesDisplay(original.categories) + '</div>';
                html += '<div class="translated">译文: ' + formatCategoriesDisplay(product.categories) + '</div>';
                html += '</div>';
            } else {
                html += formatCategoriesDisplay(product.categories);
            }
            html += '</td>';
            
            // 标签
            html += '<td class="field-tags ' + (translateTags ? 'highlight-translate' : '') + '">';
            if (translateTags && product.tags !== original.tags) {
                html += '<div class="translation-comparison">';
                html += '<div class="original">原文: ' + (original.tags || '') + '</div>';
                html += '<div class="translated">译文: ' + (product.tags || '') + '</div>';
                html += '</div>';
            } else {
                html += (product.tags || '');
            }
            html += '</td>';
            
            // 产品的简短描述
            html += '<td class="field-short-description ' + (translateShortDescription ? 'highlight-translate' : '') + '">';
            if (translateShortDescription && product.short_description !== original.short_description) {
                html += '<div class="translation-comparison">';
                html += '<div class="original">原文: ' + (original.short_description ? original.short_description.replace(/\n/g, '<br>') : '') + '</div>';
                html += '<div class="translated">译文: ' + (product.short_description ? product.short_description.replace(/\n/g, '<br>') : '') + '</div>';
                html += '</div>';
            } else {
                html += (product.short_description ? product.short_description.replace(/\n/g, '<br>') : '');
            }
            html += '</td>';
            
            // 保质期
            html += '<td class="field-shelf-life ' + (translateShelfLife ? 'highlight-translate' : '') + '">';
            if (translateShelfLife && product.shelf_life !== original.shelf_life) {
                html += '<div class="translation-comparison">';
                html += '<div class="original">原文: ' + (original.shelf_life || '') + '</div>';
                html += '<div class="translated">译文: ' + (product.shelf_life || '') + '</div>';
                html += '</div>';
            } else {
                html += (product.shelf_life || '');
            }
            html += '</td>';
            
            // 存放方式
            html += '<td class="field-storage-method ' + (translateStorageMethod ? 'highlight-translate' : '') + '">';
            if (translateStorageMethod && product.storage_method !== original.storage_method) {
                html += '<div class="translation-comparison">';
                html += '<div class="original">原文: ' + (original.storage_method || '') + '</div>';
                html += '<div class="translated">译文: ' + (product.storage_method || '') + '</div>';
                html += '</div>';
            } else {
                html += (product.storage_method || '');
            }
            html += '</td>';
            
            // 原产国
            html += '<td class="field-country-of-origin ' + (translateCountryOfOrigin ? 'highlight-translate' : '') + '">';
            if (translateCountryOfOrigin && product.country_of_origin !== original.country_of_origin) {
                html += '<div class="translation-comparison">';
                html += '<div class="original">原文: ' + (original.country_of_origin || '') + '</div>';
                html += '<div class="translated">译文: ' + (product.country_of_origin || '') + '</div>';
                html += '</div>';
            } else {
                html += (product.country_of_origin || '');
            }
            html += '</td>';
            
            html += '<td>' + (product.images ? product.images.join(', ') : '') + '</td>';
            html += '</tr>';
        });
        
        html += '</tbody></table>';
        html += '</div>';
        
        $('#product-preview').html(html);
        
        // 重新初始化表格交互功能
        initTableInteractions();
    }
    

    
    // 下载翻译后的 XLSX
    function downloadTranslatedXLSX() {
        if (translatedData.length === 0) {
            alert('没有翻译数据可下载');
            return;
        }
        
        // 准备数据
        const xlsxData = [
            ['商品编号', '英文品牌', '商品中文品名', '商品英文品名', '产品描述', '商品规格', '长', '宽', '高', '毛重（kg)', '保质期', '产品分类', '标签', '存放方式', '原产国']
        ];
        
        translatedData.forEach(function(product, index) {
            // 从原始数据获取未翻译的字段
            const originalProduct = csvData[index];
            
            xlsxData.push([
                product.sku || '',                           // 商品编号（不翻译）
                originalProduct.brand || '',                 // 英文品牌（不翻译）
                product.name || '',                          // 商品中文品名（已翻译）
                product.name_en || '',                       // 商品英文品名（已翻译）
                product.description || '',                   // 产品描述（已翻译）
                originalProduct.original_spec || '',         // 商品规格（原始数据）
                originalProduct.original_length || '',       // 长（原始数据，毫米）
                originalProduct.original_width || '',        // 宽（原始数据，毫米）
                originalProduct.original_height || '',       // 高（原始数据，毫米）
                originalProduct.original_weight || '',       // 毛重（原始数据，kg）
                product.shelf_life || '',                    // 保质期（已翻译）
                product.categories || '',                    // 产品分类（已翻译）
                product.tags || '',                          // 标签（已翻译）
                product.storage_method || '',                // 存放方式（已翻译）
                product.country_of_origin || ''              // 原产国（已翻译）
            ]);
        });
        
        // 创建工作簿
        const wb = XLSX.utils.book_new();
        const ws = XLSX.utils.aoa_to_sheet(xlsxData);
        
        // 设置列宽
        const colWidths = [
            { wch: 12 }, // 商品编号
            { wch: 15 }, // 英文品牌
            { wch: 25 }, // 商品中文品名
            { wch: 50 }, // 产品描述
            { wch: 20 }, // 商品规格
            { wch: 8 },  // 长
            { wch: 8 },  // 宽
            { wch: 8 },  // 高
            { wch: 12 }, // 毛重（kg)
            { wch: 12 }, // 保质期
            { wch: 60 }, // 产品分类
            { wch: 20 }, // 标签
            { wch: 20 }, // 存放方式
            { wch: 15 }  // 原产国
        ];
        ws['!cols'] = colWidths;
        
        // 添加工作表到工作簿
        XLSX.utils.book_append_sheet(wb, ws, '翻译后产品数据');
        
        // 下载文件
        XLSX.writeFile(wb, 'translated-products-' + new Date().getTime() + '.xlsx');
        
        showMessage('翻译后的 XLSX 文件下载成功！', 'success');
    }
    
    // 显示翻译进度
    function showTranslationProgress() {
        $('#translation-progress').show();
        $('.translation-section .progress-fill').css('width', '0%');
        $('.translation-section .progress-text').text('翻译进度: 0%');
    }
    
    // 更新翻译进度
    function updateTranslationProgress(completed, total) {
        const percentage = Math.round((completed / total) * 100);
        $('.translation-section .progress-fill').css('width', percentage + '%');
        $('.translation-section .progress-text').text('翻译进度: ' + percentage + '%');
    }
    
    // 隐藏翻译进度
    function hideTranslationProgress() {
        setTimeout(function() {
            $('#translation-progress').hide();
        }, 1000);
    }
    
    // 更新翻译字段高亮显示
    function updateTranslationHighlight() {
        const translateName = $('#translate-name').is(':checked');
        const translateDescription = $('#translate-description').is(':checked');
        const translateCategory = $('#translate-category').is(':checked');
        const translateTags = $('#translate-tags').is(':checked');
        const translateShortDescription = $('#translate-short-description').is(':checked');
        const translateShelfLife = $('#translate-shelf-life').is(':checked');
        const translateStorageMethod = $('#translate-storage-method').is(':checked');
        const translateCountryOfOrigin = $('#translate-country-of-origin').is(':checked');
        
        // 移除所有高亮
        $('.product-preview-table .field-brand').removeClass('highlight-translate');
        $('.product-preview-table .field-name').removeClass('highlight-translate');
        $('.product-preview-table .field-description').removeClass('highlight-translate');
        $('.product-preview-table .field-category').removeClass('highlight-translate');
        $('.product-preview-table .field-tags').removeClass('highlight-translate');
        $('.product-preview-table .field-short-description').removeClass('highlight-translate');
        $('.product-preview-table .field-shelf-life').removeClass('highlight-translate');
        $('.product-preview-table .field-storage-method').removeClass('highlight-translate');
        $('.product-preview-table .field-country-of-origin').removeClass('highlight-translate');
        
        // 添加选中字段的高亮
        if (translateName) {
            $('.product-preview-table .field-name').addClass('highlight-translate');
        }
        if (translateDescription) {
            $('.product-preview-table .field-description').addClass('highlight-translate');
        }
        if (translateCategory) {
            $('.product-preview-table .field-category').addClass('highlight-translate');
        }
        if (translateTags) {
            $('.product-preview-table .field-tags').addClass('highlight-translate');
        }
        if (translateShortDescription) {
            $('.product-preview-table .field-short-description').addClass('highlight-translate');
        }
        if (translateShelfLife) {
            $('.product-preview-table .field-shelf-life').addClass('highlight-translate');
        }
        if (translateStorageMethod) {
            $('.product-preview-table .field-storage-method').addClass('highlight-translate');
        }
        if (translateCountryOfOrigin) {
            $('.product-preview-table .field-country-of-origin').addClass('highlight-translate');
        }
        
        // 更新表头提示
        updateTableHeaders(translateName, translateDescription, translateCategory, translateTags, translateShortDescription, translateShelfLife, translateStorageMethod, translateCountryOfOrigin);
    }
    
    // 更新表头提示
    function updateTableHeaders(translateName, translateDescription, translateCategory, translateTags, translateShortDescription, translateShelfLife, translateStorageMethod, translateCountryOfOrigin) {
        const table = $('.product-preview-table');
        
        // 重置表头
        table.find('thead th').removeClass('header-translate');
        
        // 添加翻译标记 (根据新的12列顺序)
        if (translateName) {
            table.find('thead th:eq(2)').addClass('header-translate').attr('title', '此字段将被翻译'); // 产品中文名称
        }
        if (translateDescription) {
            table.find('thead th:eq(4)').addClass('header-translate').attr('title', '此字段将被翻译'); // 产品描述
        }
        if (translateCategory) {
            table.find('thead th:eq(5)').addClass('header-translate').attr('title', '此字段将被翻译'); // 产品分类
        }
        if (translateTags) {
            table.find('thead th:eq(6)').addClass('header-translate').attr('title', '此字段将被翻译'); // 标签
        }
        if (translateShortDescription) {
            table.find('thead th:eq(7)').addClass('header-translate').attr('title', '此字段将被翻译'); // 产品的简短描述
        }
        if (translateShelfLife) {
            table.find('thead th:eq(8)').addClass('header-translate').attr('title', '此字段将被翻译'); // 保质期
        }
        if (translateStorageMethod) {
            table.find('thead th:eq(9)').addClass('header-translate').attr('title', '此字段将被翻译'); // 存放方式
        }
        if (translateCountryOfOrigin) {
            table.find('thead th:eq(10)').addClass('header-translate').attr('title', '此字段将被翻译'); // 原产国
        }
    }
    
    // 下载 XLSX 模板
    function downloadXLSXTemplate() {
        // 创建示例数据 - 新的15列格式
        const templateData = [
            // 表头 - 新格式（15列）
            ['商品编号', '英文品牌', '商品中文品名', '商品英文品名', '产品描述', '商品规格', '长', '宽', '高', '毛重（kg)', '保质期', '产品分类', '标签', '存放方式', '原产国'],
            
            // 示例1：单个简单分类
            [
                'PROD001',
                'Quality Brand',
                '经典原味薯片',
                'Classic Original Potato Chips',
                '香脆可口的经典原味薯片，采用优质土豆制作，口感酥脆，是休闲时光的完美选择。无添加防腐剂，健康美味。',
                '500g*大包装',  // 商品规格（包含*分隔的净重信息）
                '200',     // 长(mm)
                '150',     // 宽(mm)
                '50',      // 高(mm)
                '0.5',     // 毛重(kg)
                '12个月',
                '食品',  // 单个分类
                '美味,香脆,零食',
                '阴凉干燥处保存',
                '中国'     // 原产国
            ],
            
            // 示例2：多层级分类
            [
                'PROD002',
                'Delicious House',
                '海苔味薯片',
                'Seaweed Flavored Potato Chips',
                '独特的海苔风味薯片，融合了海洋的鲜美和薯片的香脆，带来全新的味觉体验。精选优质海苔，营养丰富。',
                '300g*中包装',  // 商品规格（包含*分隔的净重信息）
                '180',     // 长(mm)
                '120',     // 宽(mm)
                '40',      // 高(mm)
                '0.3',     // 毛重(kg)
                '10个月',
                '食品 > 零食 > 薯片',  // 3级分类
                '海苔,薯片,零食',
                '密封保存，避免阳光直射',
                '日本'     // 原产国
            ],
            
            // 示例3：多个分类
            [
                'PROD003',
                'Healthy Choice',
                '有机蔬菜脆片',
                'Organic Vegetable Crisps',
                '100%有机蔬菜制作的健康脆片，包含胡萝卜、甜菜根、红薯等多种蔬菜，低脂肪高纤维，是健康零食的首选。',
                '200g*小包装',  // 商品规格（包含*分隔的净重信息）
                '150',     // 长(mm)
                '100',     // 宽(mm)
                '30',      // 高(mm)
                '0.2',     // 毛重(kg)
                '8个月',
                '食品 > 零食, 健康食品, 有机产品',  // 多个分类
                '有机,健康,蔬菜,脆片',
                '常温保存，开封后尽快食用',
                '美国'     // 原产国
            ],
            
            // 示例4：复杂分类组合
            [
                'PROD004',
                'International Food',
                '进口巧克力饼干',
                'Imported Chocolate Cookies',
                '来自欧洲的精品巧克力饼干，采用比利时巧克力和法国黄油制作，口感丰富层次分明，是下午茶的完美搭配。',
                '1200g*礼盒装',  // 商品规格（包含*分隔的净重信息）
                '250',     // 长(mm)
                '200',     // 宽(mm)
                '80',      // 高(mm)
                '1.2',     // 毛重(kg)
                '18个月',
                '食品 > 零食 > 饼干 > 巧克力味, 进口商品 > 欧洲, 高端零食, 礼品推荐',  // 复杂分类
                '巧克力,饼干,进口,高端',
                '阴凉干燥处，避免高温',
                '比利时'   // 原产国
            ],
            
            // 示例5：深层级分类
            [
                'PROD005',
                'Tech Pioneer',
                '智能手机保护壳',
                'Smartphone Case',
                '专为最新款智能手机设计的保护壳，采用军工级材料，提供360度全方位保护，同时保持手机的纤薄手感。',
                '50g*透明款',  // 商品规格（包含*分隔的净重信息）
                '160',     // 长(mm)
                '80',      // 宽(mm)
                '10',      // 高(mm)
                '0.05',    // 毛重(kg)
                '24个月',
                '电子产品 > 手机配件 > 保护壳 > 硅胶材质 > 透明款',  // 5级深度分类
                '手机壳,保护,硅胶,透明',
                '常温保存，避免尖锐物品',
                '韩国'     // 原产国
            ],
            
            // 示例6：同名子分类在不同主分类下
            [
                'PROD006',
                'Fashion Trend',
                '男士休闲T恤',
                'Men\'s Casual T-Shirt',
                '100%纯棉材质的男士休闲T恤，版型修身舒适，适合日常穿着。多种颜色可选，是衣橱必备的基础款。',
                '300g*L码',     // 商品规格（包含*分隔的净重信息）
                '300',     // 长(mm)
                '250',     // 宽(mm)
                '20',      // 高(mm)
                '0.3',     // 毛重(kg)
                '无保质期',
                '服装 > 男装 > T恤 > 短袖, 时尚单品 > 基础款',  // 不同主分类下的相似结构
                '男装,T恤,纯棉,休闲',
                '悬挂晾干，避免暴晒',
                '土耳其'   // 原产国
            ],
            
            // 示例7：女装同样的子分类名称
            [
                'PROD007',
                'Fashion Trend',
                '女士休闲T恤',
                'Women\'s Casual T-Shirt',
                '柔软舒适的女士休闲T恤，采用优质棉质面料，版型宽松舒适，适合各种场合穿着。简约设计，百搭实用。',
                '250g*M码',     // 商品规格（包含*分隔的净重信息）
                '280',     // 长(mm)
                '230',     // 宽(mm)
                '20',      // 高(mm)
                '0.25',    // 毛重(kg)
                '无保质期',
                '服装 > 女装 > T恤 > 短袖, 时尚单品 > 基础款',  // 与男装类似的结构，但在不同主分类下
                '女装,T恤,纯棉,休闲',
                '机洗冷水，低温烘干',
                '越南'     // 原产国
            ],
            
            // 示例8：季节性商品多分类
            [
                'PROD008',
                'Four Seasons',
                '冬季保暖围巾',
                'Winter Warm Scarf',
                '精选羊毛材质制作的保暖围巾，柔软亲肤，保暖效果极佳。经典格纹设计，时尚百搭，是冬季必备单品。',
                '400g*经典款',  // 商品规格（包含*分隔的净重信息）
                '1800',    // 长(mm)
                '300',     // 宽(mm)
                '30',      // 高(mm)
                '0.4',     // 毛重(kg)
                '无保质期',
                '服装 > 配饰 > 围巾, 季节商品 > 冬季用品, 保暖用品 > 围巾, 礼品推荐',  // 多维度分类
                '围巾,保暖,羊毛,冬季',
                '干洗或手洗，平铺晾干',
                '苏格兰'   // 原产国
            ],
            
            // 示例9：促销商品
            [
                'PROD009',
                'Special Price',
                '限时特价咖啡豆',
                'Limited Time Special Coffee Beans',
                '来自哥伦比亚的精品咖啡豆，中度烘焙，口感醇厚香浓。现在限时特价，数量有限，先到先得。',
                '500g*装',  // 商品规格（包含*分隔的净重信息）
                '120',     // 长(mm)
                '80',      // 宽(mm)
                '150',     // 高(mm)
                '0.6',     // 毛重(kg)
                '24个月',
                '食品 > 饮品 > 咖啡 > 咖啡豆, 促销商品 > 限时特价, 进口商品 > 南美洲',  // 促销和地区分类
                '咖啡豆,哥伦比亚,特价,限时',
                '密封保存，避免潮湿',
                '哥伦比亚' // 原产国
            ],
            
            // 示例10：新品推荐
            [
                'PROD010',
                'Innovation Tech',
                '无线蓝牙耳机',
                'Wireless Bluetooth Headphones',
                '最新款无线蓝牙耳机，采用先进的降噪技术，音质清晰纯净。超长续航，快速充电，是音乐爱好者的理想选择。',
                '800g*旗舰版',  // 商品规格（包含*分隔的净重信息）
                '200',     // 长(mm)
                '150',     // 宽(mm)
                '80',      // 高(mm)
                '0.8',     // 毛重(kg)
                '24个月',
                '电子产品 > 音频设备 > 耳机 > 无线耳机 > 蓝牙耳机, 新品推荐, 热销商品',  // 深层级+推荐分类
                '蓝牙耳机,无线,降噪,音乐',
                '干燥环境，避免水分',
                '丹麦'     // 原产国
            ]
        ];
        
        // 创建工作簿
        const wb = XLSX.utils.book_new();
        const ws = XLSX.utils.aoa_to_sheet(templateData);
        
        // 设置列宽 - 新格式（14列）
        const colWidths = [
            { wch: 12 }, // 商品编号
            { wch: 15 }, // 英文品牌
            { wch: 25 }, // 商品中文品名
            { wch: 50 }, // 产品描述
            { wch: 15 }, // 商品规格
            { wch: 8 },  // 长
            { wch: 8 },  // 宽
            { wch: 8 },  // 高
            { wch: 12 }, // 毛重（kg)
            { wch: 12 }, // 保质期
            { wch: 60 }, // 产品分类（最重要的列，设置更宽）
            { wch: 20 }, // 标签
            { wch: 20 }, // 存放方式
            { wch: 15 }  // 原产国
        ];
        ws['!cols'] = colWidths;
        
        // 添加工作表到工作簿
        XLSX.utils.book_append_sheet(wb, ws, '产品数据');
        
        // 创建字段说明工作表
        const instructionData = [
            ['字段名', '说明', '示例', '注意事项'],
            ['商品编号', '产品唯一编号', 'PROD001', '必须唯一，建议使用字母+数字，自动生成图片文件名'],
            ['英文品牌', '产品品牌英文名称', 'Quality Brand', '可以为空，不会被翻译'],
            ['商品中文品名', '产品中文标题', '经典原味薯片', '必填，建议简洁明了'],
            ['产品描述', '详细产品描述', '香脆可口的经典原味薯片...', '支持HTML格式'],
            ['商品规格', '规格描述（净重*规格名）', '500g*大包装', '*前为净重，*后为规格名，会自动分离'],
            ['长', '产品长度(mm)', '200', '单位：毫米，页面显示时自动转换为厘米'],
            ['宽', '产品宽度(mm)', '150', '单位：毫米，页面显示时自动转换为厘米'],
            ['高', '产品高度(mm)', '50', '单位：毫米，页面显示时自动转换为厘米'],
            ['毛重（kg)', '产品毛重', '0.5', '单位：千克'],
            ['保质期', '保质期信息', '12个月', '可以为空'],
            ['产品分类', '多分类支持', '食品 > 零食 > 薯片, 促销商品', '支持多分类和无限层级'],
            ['标签', '产品标签', '美味,香脆,零食', '用逗号分隔多个标签'],
            ['存放方式', '储存方法', '阴凉干燥处保存', '可以为空'],
            ['原产国', '产品原产国', '中国', '可以为空，支持翻译']
        ];
        
        const instructionWs = XLSX.utils.aoa_to_sheet(instructionData);
        instructionWs['!cols'] = [
            { wch: 15 }, // 字段名
            { wch: 20 }, // 说明
            { wch: 30 }, // 示例
            { wch: 40 }  // 注意事项
        ];
        XLSX.utils.book_append_sheet(wb, instructionWs, '字段说明');
        
        // 创建分类格式说明工作表
        const categoryData = [
            ['分类格式', '示例', '说明', '创建结果'],
            ['单个分类', '食品', '最简单的分类格式', '创建"食品"分类'],
            ['多层级分类', '食品 > 零食 > 薯片', '使用>表示层级关系', '创建3级分类层级'],
            ['多个分类', '食品 > 零食, 促销商品', '使用逗号分隔多个分类', '产品属于2个分类'],
            ['复杂组合', '食品 > 零食 > 薯片, 促销商品 > 限时特价', '多个多层级分类', '产品属于多个层级分类'],
            ['深层级', '电子产品 > 手机 > 智能手机 > Android > 华为', '支持任意深度', '创建5级分类层级'],
            ['同名子分类', 'A主分类 > a.1子分类, B主分类 > a.1子分类', '不同主分类下的同名子分类', '创建两个不同的a.1子分类']
        ];
        
        const categoryWs = XLSX.utils.aoa_to_sheet(categoryData);
        categoryWs['!cols'] = [
            { wch: 15 }, // 分类格式
            { wch: 50 }, // 示例
            { wch: 25 }, // 说明
            { wch: 30 }  // 创建结果
        ];
        XLSX.utils.book_append_sheet(wb, categoryWs, '分类格式说明');
        
        // 创建简短描述格式说明工作表
        const shortDescData = [
            ['合并项目', '来源字段', '格式', '示例'],
            ['净重', '商品规格（*之前）', '净重 [数值]', '净重 500g'],
            ['重量', '毛重（kg）字段', '重量 [数值]kg', '重量 0.5kg'],
            ['规格', '商品规格（完整）', '规格 [完整规格]', '规格 500g*大包装'],
            ['尺寸', '长x宽x高(mm→cm)', '尺寸 [长x宽x高cm]', '尺寸 20.0x15.0x5.0cm'],
            ['分隔符', '换行符分隔', '每项占一行', '净重 500g\n重量 0.5kg\n规格 500g*大包装\n尺寸 20.0x15.0x5.0cm'],
            ['完整示例', '所有字段合并', '净重 xxx\n重量 xxxkg\n规格 xxx\n尺寸 xxxcm', '净重 500g\n重量 0.5kg\n规格 500g*大包装\n尺寸 20.0x15.0x5.0cm'],
            ['产品图片', '商品编号自动生成', '[商品编号].png', 'PROD001.png'],
            ['单位转换', 'Excel输入毫米，页面显示厘米', '200mm → 20.0cm', '输入200，显示20.0cm'],
            ['重量区别', '净重vs重量', '净重=商品规格*前，重量=毛重字段', '净重 500g（内容物），重量 0.5kg（包装+内容物）']
        ];
        
        const shortDescWs = XLSX.utils.aoa_to_sheet(shortDescData);
        shortDescWs['!cols'] = [
            { wch: 15 }, // 合并项目
            { wch: 20 }, // 来源字段
            { wch: 25 }, // 格式
            { wch: 35 }  // 示例
        ];
        XLSX.utils.book_append_sheet(wb, shortDescWs, '简短描述格式说明');
        
        // 下载文件
        XLSX.writeFile(wb, 'woocommerce_products_template.xlsx');
        
        showMessage('XLSX 模板下载成功！包含10个示例产品和详细说明（14列格式，包含原产国字段，毫米输入厘米显示，换行符分隔，自动生成图片文件名）', 'success');
    }
    
    // 显示消息提示
    function showMessage(message, type) {
        // 确保jQuery可用
        if (typeof jQuery === 'undefined') {
            alert(message);
            return;
        }
        
        const messageDiv = jQuery('<div class="upload-message ' + type + '">' + message + '</div>');
        jQuery('.upload-section').first().prepend(messageDiv);
        
        setTimeout(function() {
            messageDiv.fadeOut(function() {
                messageDiv.remove();
            });
        }, 3000);
    }
    
    // 测试属性创建
    function testAttributes() {
        if (!confirm('这将创建一个测试产品来验证属性功能，确定继续吗？')) {
            return;
        }
        
        $.ajax({
            url: woo_bulk_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'test_attributes',
                nonce: woo_bulk_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    showMessage('属性测试完成！测试产品ID: ' + response.data.product_id + '。请检查WordPress调试日志查看详细信息。', 'success');
                } else {
                    showMessage('属性测试失败: ' + response.data, 'error');
                }
            },
            error: function() {
                showMessage('测试请求失败', 'error');
            }
        });
    }
    
    // 测试属性项创建
    function testAttributeTerms() {
        if (!confirm('这将直接测试属性项的创建，确定继续吗？')) {
            return;
        }
        
        $.ajax({
            url: woo_bulk_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'test_attribute_terms',
                nonce: woo_bulk_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    let message = '属性项测试结果：\n';
                    response.data.forEach(function(result) {
                        message += '\n' + result.attribute_label + ' (' + result.attribute + '): ';
                        message += result.success ? '✅ ' + result.message : '❌ ' + result.message;
                        if (result.term_id) {
                            message += ' (Term ID: ' + result.term_id + ')';
                        }
                    });
                    alert(message);
                    showMessage('属性项测试完成！请查看弹窗结果。', 'success');
                } else {
                    showMessage('属性项测试失败: ' + response.data, 'error');
                }
            },
            error: function() {
                showMessage('测试请求失败', 'error');
            }
        });
    }
    
    // 测试属性项创建
    function testAttributeTerms() {
        if (!confirm('这将直接测试属性项的创建，确定继续吗？')) {
            return;
        }
        
        $.ajax({
            url: woo_bulk_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'test_attribute_terms',
                nonce: woo_bulk_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    let message = '属性项测试结果：\n';
                    response.data.forEach(function(result) {
                        message += '\n' + result.attribute_label + ' (' + result.attribute + '): ';
                        message += result.success ? '✅ ' + result.message : '❌ ' + result.message;
                        if (result.term_id) {
                            message += ' (Term ID: ' + result.term_id + ')';
                        }
                    });
                    alert(message);
                    showMessage('属性项测试完成！请查看弹窗结果。', 'success');
                } else {
                    showMessage('属性项测试失败: ' + response.data, 'error');
                }
            },
            error: function() {
                showMessage('测试请求失败', 'error');
            }
        });
    }
    // 预览分类
    function previewCategories() {
        showMessage('正在分析分类...', 'info');
        
        $.ajax({
            url: woo_bulk_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'preview_categories',
                nonce: woo_bulk_ajax.nonce,
                products: JSON.stringify(csvData)
            },
            success: function(response) {
                if (response.success) {
                    displayCategoryPreview(response.data);
                    $('#create-categories-only').show();
                    showMessage('分类分析完成！', 'success');
                } else {
                    showMessage('分类分析失败: ' + response.data, 'error');
                }
            },
            error: function() {
                showMessage('分类分析请求失败', 'error');
            }
        });
    }
    
    // 显示分类预览
    function displayCategoryPreview(data) {
        let html = '<div class="category-preview-results">';
        
        // 统计信息
        html += '<div class="category-stats">';
        html += '<div class="stat-item"><span class="stat-number">' + data.total_products + '</span><span class="stat-label">个产品</span></div>';
        html += '<div class="stat-item"><span class="stat-number">' + data.total_paths + '</span><span class="stat-label">个分类路径</span></div>';
        html += '<div class="stat-item"><span class="stat-number">' + data.existing_count + '</span><span class="stat-label">已存在分类</span></div>';
        html += '<div class="stat-item"><span class="stat-number">' + data.create_count + '</span><span class="stat-label">待创建分类</span></div>';
        html += '</div>';
        
        // 分类列表
        if (data.create_count > 0) {
            html += '<div class="category-section">';
            html += '<h4>🆕 待创建的分类 (' + data.create_count + '个)</h4>';
            html += '<div class="category-list">';
            
            // 按层级排序
            const sortedCategories = data.categories_to_create.sort(function(a, b) {
                if (a.level !== b.level) {
                    return a.level - b.level;
                }
                return a.full_path.localeCompare(b.full_path);
            });
            
            sortedCategories.forEach(function(category) {
                html += '<div class="category-item create-category level-' + category.level + '">';
                html += '<span class="category-icon">📁</span>';
                html += '<span class="category-name">' + category.name + '</span>';
                html += '<span class="category-path">' + category.full_path + '</span>';
                if (category.parent_name) {
                    html += '<span class="category-parent">← ' + category.parent_name + '</span>';
                }
                html += '<span class="category-level">L' + category.level + '</span>';
                html += '</div>';
            });
            
            html += '</div>';
            html += '</div>';
        }
        
        if (data.existing_count > 0) {
            html += '<div class="category-section">';
            html += '<h4>✅ 已存在的分类 (' + data.existing_count + '个)</h4>';
            html += '<div class="category-list">';
            
            // 按层级排序
            const sortedExisting = data.existing_categories.sort(function(a, b) {
                if (a.level !== b.level) {
                    return a.level - b.level;
                }
                return a.full_path.localeCompare(b.full_path);
            });
            
            sortedExisting.forEach(function(category) {
                html += '<div class="category-item existing-category level-' + category.level + '">';
                html += '<span class="category-icon">✅</span>';
                html += '<span class="category-name">' + category.name + '</span>';
                html += '<span class="category-path">' + category.full_path + '</span>';
                if (category.parent_name) {
                    html += '<span class="category-parent">← ' + category.parent_name + '</span>';
                }
                html += '<span class="category-level">L' + category.level + '</span>';
                html += '<span class="category-id">#' + category.id + '</span>';
                html += '</div>';
            });
            
            html += '</div>';
            html += '</div>';
        }
        
        html += '</div>';
        
        $('#category-preview-results').html(html);
    }
    
    // 仅创建分类
    function createCategoriesOnly() {
        if (confirm('确定要创建所有待创建的分类吗？这不会创建产品，只会创建分类。')) {
            showMessage('正在创建分类...', 'info');
            
            // 创建一个空的产品数组，只用于触发分类创建
            const dummyProducts = csvData.map(function(product) {
                return {
                    name: 'dummy',
                    categories: product.categories
                };
            });
            
            $.ajax({
                url: woo_bulk_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'preview_categories', // 重用预览接口来创建分类
                    nonce: woo_bulk_ajax.nonce,
                    products: JSON.stringify(dummyProducts)
                },
                success: function(response) {
                    if (response.success) {
                        showMessage('分类创建完成！已创建 ' + response.data.create_count + ' 个新分类', 'success');
                        // 重新预览分类状态
                        previewCategories();
                    } else {
                        showMessage('分类创建失败: ' + response.data, 'error');
                    }
                },
                error: function() {
                    showMessage('分类创建请求失败', 'error');
                }
            });
        }
    }
    
    // 强制注册分类法
    function forceRegisterTaxonomies() {
        if (!confirm('这将强制重新注册所有属性分类法，确定继续吗？')) {
            return;
        }
        
        // 确保jQuery可用
        if (typeof jQuery === 'undefined') {
            showMessage('jQuery未正确加载，无法执行操作', 'error');
            return;
        }
        
        // 确保woo_bulk_ajax对象可用
        if (typeof woo_bulk_ajax === 'undefined' || !woo_bulk_ajax.ajax_url || !woo_bulk_ajax.nonce) {
            showMessage('AJAX配置未正确加载，无法执行操作', 'error');
            return;
        }
        
        jQuery.ajax({
            url: woo_bulk_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'force_register_taxonomies',
                nonce: woo_bulk_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    let message = '分类法注册结果：\n';
                    response.data.forEach(function(result) {
                        message += '\n' + result.attribute + ': ';
                        message += result.exists ? '✅ ' + result.message : '❌ ' + result.message;
                        if (result.taxonomy !== 'N/A') {
                            message += ' (' + result.taxonomy + ')';
                        }
                    });
                    alert(message);
                    showMessage('分类法注册完成！现在可以再次测试属性项创建。', 'success');
                } else {
                    showMessage('分类法注册失败: ' + (response.data || '未知错误'), 'error');
                }
            },
            error: function(xhr, status, error) {
                showMessage('注册请求失败: ' + error, 'error');
            }
        });
    }
    
    // 批量添加水印
    function applyWatermarkToAllImages() {
        // 重置进度状态
        let totalProcessed = 0;
        let totalFailed = 0;
        let currentBatch = 0;
        const batchSize = 3; // 减少每批处理数量到3张图片
        let retryCount = 0;
        const maxRetries = 3;
        
        showWatermarkProgress();
        
        function processBatch() {
            const formData = new FormData();
            formData.append('action', 'apply_watermark_to_all_images');
            formData.append('nonce', woo_bulk_ajax.nonce);
            formData.append('batch_number', currentBatch);
            formData.append('batch_size', batchSize);
            formData.append('total_processed', totalProcessed);
            formData.append('total_failed', totalFailed);
            
            $.ajax({
                url: woo_bulk_ajax.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                timeout: 120000, // 增加超时时间到120秒
                success: function(response) {
                    retryCount = 0; // 重置重试计数
                    
                    if (response.success) {
                        const data = response.data;
                        
                        // 更新总计数
                        totalProcessed = data.processed;
                        totalFailed = data.failed;
                        
                        // 更新进度显示
                        updateWatermarkProgress(data.progress_percent, data.message, {
                            processed: totalProcessed,
                            failed: totalFailed,
                            total: data.total,
                            currentBatch: data.current_batch
                        });
                        
                        console.log(`批次 ${data.current_batch} 完成: 成功 ${data.batch_processed}, 失败 ${data.batch_failed}`);
                        
                        if (data.completed) {
                            // 所有处理完成
                            hideWatermarkProgress();
                            
                            const successMsg = `批量添加水印完成！\n` +
                                `成功处理: ${totalProcessed} 张图片\n` +
                                `失败: ${totalFailed} 张图片\n` +
                                `总计: ${data.total} 张图片`;
                            
                            alert(successMsg);
                            showMessage('批量水印添加完成！', 'success');
                        } else {
                            // 继续处理下一批
                            currentBatch = data.next_batch;
                            
                            // 增加延迟，避免服务器压力过大
                            setTimeout(processBatch, 2000);
                        }
                    } else {
                        // 尝试重试
                        if (retryCount < maxRetries) {
                            retryCount++;
                            console.log(`批次 ${currentBatch + 1} 失败，正在重试 (${retryCount}/${maxRetries})`);
                            updateWatermarkProgress(null, `批次 ${currentBatch + 1} 失败，正在重试 (${retryCount}/${maxRetries})...`, null);
                            setTimeout(processBatch, 3000); // 重试前等待3秒
                        } else {
                            hideWatermarkProgress();
                            const errorMsg = response.data || '批量添加水印失败';
                            alert(errorMsg + '\n\n已重试' + maxRetries + '次，请检查服务器状态或联系管理员。');
                            showMessage(errorMsg, 'error');
                        }
                    }
                },
                error: function(xhr, status, error) {
                    // 尝试重试
                    if (retryCount < maxRetries && (status === 'timeout' || status === 'error')) {
                        retryCount++;
                        console.log(`批次 ${currentBatch + 1} 网络错误，正在重试 (${retryCount}/${maxRetries}): ${status}`);
                        updateWatermarkProgress(null, `网络错误，正在重试 (${retryCount}/${maxRetries})...`, null);
                        setTimeout(processBatch, 5000); // 网络错误重试前等待5秒
                        return;
                    }
                    
                    hideWatermarkProgress();
                    
                    let errorMsg = '批量添加水印失败: ';
                    if (status === 'timeout') {
                        errorMsg += '请求超时，服务器可能负载过高。建议稍后重试或联系管理员检查服务器性能。';
                    } else if (status === 'error') {
                        errorMsg += '网络连接错误，请检查网络连接后重试。';
                    } else {
                        errorMsg += error;
                    }
                    
                    console.error('批量水印AJAX错误:', xhr, status, error);
                    alert(errorMsg + '\n\n已重试' + maxRetries + '次失败。');
                    showMessage(errorMsg, 'error');
                }
            });
        }
        
        // 开始处理第一批
        processBatch();
    }
    
    // 显示水印处理进度
    function showWatermarkProgress() {
        // 创建专门的水印进度显示
        let progressHtml = `
            <div id="watermark-progress" class="watermark-progress-container">
                <h4>🎨 批量添加水印进行中...</h4>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 0%"></div>
                </div>
                <div class="progress-details">
                    <div class="progress-text">准备开始...</div>
                    <div class="progress-stats">
                        <span class="stat-item">✅ 成功: <span class="success-count">0</span></span>
                        <span class="stat-item">❌ 失败: <span class="failed-count">0</span></span>
                        <span class="stat-item">📊 总计: <span class="total-count">-</span></span>
                        <span class="stat-item">🔄 当前批次: <span class="batch-count">1</span></span>
                    </div>
                </div>
                <div class="progress-tips">
                    <small>💡 提示: 正在分批处理图片，请耐心等待。处理时间取决于图片数量和大小。</small>
                </div>
            </div>
        `;
        
        $('#upload-results').html(progressHtml);
    }
    
    // 更新水印处理进度
    function updateWatermarkProgress(percent, message, stats) {
        $('#watermark-progress .progress-fill').css('width', percent + '%');
        $('#watermark-progress .progress-text').text(`${message} (${percent}%)`);
        
        if (stats) {
            $('#watermark-progress .success-count').text(stats.processed);
            $('#watermark-progress .failed-count').text(stats.failed);
            $('#watermark-progress .total-count').text(stats.total);
            $('#watermark-progress .batch-count').text(stats.currentBatch);
        }
    }
    
    // 隐藏水印处理进度
    function hideWatermarkProgress() {
        setTimeout(function() {
            $('#watermark-progress').fadeOut(500, function() {
                $(this).remove();
            });
        }, 2000); // 2秒后隐藏
    }
    
    // 重置批量水印处理状态
    function resetWatermarkBatch() {
        $.ajax({
            url: woo_bulk_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'reset_watermark_batch',
                nonce: woo_bulk_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('批量水印处理状态已重置！\n\n' + response.data.message);
                    showMessage('批量水印处理状态已重置', 'success');
                } else {
                    alert('重置失败: ' + (response.data || '未知错误'));
                    showMessage('重置失败', 'error');
                }
            },
            error: function(xhr, status, error) {
                alert('重置过程中发生错误: ' + error);
                showMessage('重置失败', 'error');
            }
        });
    }
});