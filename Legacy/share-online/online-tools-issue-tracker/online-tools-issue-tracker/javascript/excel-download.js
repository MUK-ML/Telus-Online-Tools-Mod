function downloadExcel(url, data, onComplete) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', url, true);
    xhr.responseType = 'blob';
    xhr.timeout = 120000;
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
    xhr.onload = function () {
        try {
            var contentType = (xhr.getResponseHeader('Content-Type') || '').split(';')[0];
            if (xhr.status !== 200 || contentType !== 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
                throw new Error('Export failed');
            }
            var disposition = xhr.getResponseHeader('Content-Disposition') || '';
            var utf8Name = /filename\*=UTF-8''([^;]+)/i.exec(disposition);
            var plainName = /filename="([^"]+)"/i.exec(disposition);
            var fileName = utf8Name ? decodeURIComponent(utf8Name[1]) : (plainName ? plainName[1] : 'export.xlsx');
            var objectUrl = URL.createObjectURL(xhr.response);
            var link = document.createElement('a');
            link.href = objectUrl;
            link.download = fileName;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            setTimeout(function () { URL.revokeObjectURL(objectUrl); }, 1000);
        } catch (error) {
            alert('Could not create the Excel file. Please try again or contact the system administrator.');
        } finally {
            onComplete();
        }
    };
    xhr.onerror = xhr.ontimeout = function () {
        alert('Could not download the Excel file. Please try again.');
        onComplete();
    };
    xhr.send(data);
    return {cancel: function () { xhr.abort(); }};
}