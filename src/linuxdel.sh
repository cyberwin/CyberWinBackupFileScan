#!/bin/bash
# CSV文件路径
CSV_FILE="备份迁移.csv"

# 判断文件是否存在
if [ ! -f "$CSV_FILE" ];then
    echo "错误：找不到CSV文件 $CSV_FILE"
    exit 1
fi

echo "====================【校验预览模式】===================="
echo "Only print files to be deleted, NO deletion will be performed"
echo "========================================================"
# 跳过第一行表头，提取第2列source_abs_path
tail -n +2 "$CSV_FILE" | awk -F ',' '{print $2}' | while read -r src_path
do
    # 去除路径前后引号
    clean_path=$(echo "$src_path" | sed 's/"//g')
    echo "$clean_path"
done
echo "========================================================"
echo "Type y and press Enter to start deletion, other inputs will exit directly."
read -r input
if [ "$input" != "y" ];then
    echo "Deletion cancelled, script exited"
    exit 0
fi

echo -e "\n==================== 开始删除 ===================="
tail -n +2 "$CSV_FILE" | awk -F ',' '{print $2}' | while read -r src_path
do
    clean_path=$(echo "$src_path" | sed 's/"//g')
    if [ -f "$clean_path" ];then
        rm -f "$clean_path"
        echo "Deleted：$clean_path"
    else
        echo "File not found, skip:：$clean_path"
    fi
done
echo "All delete tasks finished"
