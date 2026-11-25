<?php
  function sanitizeInputArray($inputArray) {
    if (!is_array($inputArray)) {
      return sanitizeValue($inputArray);
    }

    foreach ($inputArray as $key => &$value) {
      if (is_array($value)) {
        $value = sanitizeInputArray($value);
      } else {
        $value = sanitizeValue($value);
      }
    }

    return $inputArray;
  }

  function sanitizeValue($value) {
    if (!is_string($value)) {
      return $value;
    }

    // Dangerous HTML tags patterns (both encoded and unencoded)
    $dangerousPatterns = [
      // Script tags
      '/<script[^>]*>.*?<\/script>/is',
      '/%3Cscript[^>]*%3E.*?%3C%2Fscript%3E/is',
      
      // Img tags with onerror/onload
      '/<img[^>]*on(error|load)[^>]*>/is',
      '/%3Cimg[^>]*on(error|load)[^>]*%3E/is',
      
      // SVG tags with embedded scripts
      '/<svg[^>]*>.*?<\/svg>/is',
      '/%3Csvg[^>]*%3E.*?%3C%2Fsvg%3E/is',
      
      // Iframe tags
      '/<iframe[^>]*>.*?<\/iframe>/is',
      '/%3Ciframe[^>]*%3E.*?%3C%2Fiframe%3E/is',
      
      // Object/Embed tags
      '/<(object|embed)[^>]*>.*?<\/(object|embed)>/is',
      '/%3C(object|embed)[^>]*%3E.*?%3C%2F(object|embed)%3E/is',
      
      // Style tags
      '/<style[^>]*>.*?<\/style>/is',
      '/%3Cstyle[^>]*%3E.*?%3C%2Fstyle%3E/is',
      
      // Base tags
      '/<base[^>]*>/is',
      '/%3Cbase[^>]*%3E/is',
      
      // Meta tags
      '/<meta[^>]*>/is',
      '/%3Cmeta[^>]*%3E/is',
      
      // Link tags
      '/<link[^>]*>/is',
      '/%3Clink[^>]*%3E/is',
      
      // Form tags
      '/<form[^>]*>.*?<\/form>/is',
      '/%3Cform[^>]*%3E.*?%3C%2Fform%3E/is',

      // Dangerous attributes (event handlers)
      '/\s+on\w+\s*=/is',  // onclick, onload, etc.
      '/%20+on\w+%20*=/is',
      
      // JavaScript protocol
      '/javascript:/is',
      '/javascript%3A/is',
      
      // VBScript protocol
      '/vbscript:/is',
      '/vbscript%3A/is',
      
      // Data URI scheme
      '/data:/is',
      '/data%3A/is',
      
      // Expression and behavior properties
      '/expression\s*\(/is',
      '/expression%28/is',
      '/behavior:/is',
      '/behavior%3A/is',
      
      // Encoded brackets
      '/%3C/i',  // <
      '/%3E/i',  // >
      '/%3c/i',  // < (lowercase)
      '/%3e/i'   // > (lowercase)
    ];

    // Event handlers to check for (both encoded and unencoded)
    $eventHandlers = [
      'onabort', 'onactivate', 'onafterprint', 'onafterscriptexecute', 
      'onanimationend', 'onanimationiteration', 'onanimationstart', 
      'onbeforeactivate', 'onbeforecopy', 'onbeforecut', 'onbeforedeactivate', 
      'onbeforepaste', 'onbeforeprint', 'onbeforescriptexecute', 'onbeforeunload', 
      'onbegin', 'onblur', 'onbounce', 'oncanplay', 'oncanplaythrough', 
      'oncellchange', 'onchange', 'onclick', 'oncontextmenu', 'oncontrolselect', 
      'oncopy', 'oncut', 'ondataavailable', 'ondatasetchanged', 'ondatasetcomplete', 
      'ondblclick', 'ondeactivate', 'ondrag', 'ondragend', 'ondragenter', 
      'ondragleave', 'ondragover', 'ondragstart', 'ondrop', 'onend', 'onerror', 
      'onfinish', 'onfocus', 'onfocusin', 'onfocusout', 'onhashchange', 'onhelp', 
      'oninput', 'oninvalid', 'onkeydown', 'onkeypress', 'onkeyup', 'onload', 
      'onloadstart', 'onmessage', 'onmousedown', 'onmouseenter', 'onmouseleave', 
      'onmousemove', 'onmouseout', 'onmouseover', 'onmouseup', 'onmousewheel', 
      'onmove', 'onmoveend', 'onmovestart', 'onpaste', 'onpause', 'onplay', 
      'onplaying', 'onprogress', 'onpropertychange', 'onreadystatechange', 'onreset', 
      'onresize', 'onresizeend', 'onresizestart', 'onrowenter', 'onrowexit', 
      'onrowsdelete', 'onrowsinserted', 'onscroll', 'onsearch', 'onseek', 
      'onseeked', 'onselect', 'onselectionchange', 'onselectstart', 'onstart', 
      'onstop', 'onsubmit', 'ontimeupdate', 'ontoggle', 'ontouchcancel', 
      'ontouchend', 'ontouchmove', 'ontouchstart', 'ontransitionend', 'onunload', 
      'onvolumechange', 'onwaiting', 'onwebkitanimationend', 'onwebkitanimationiteration', 
      'onwebkitanimationstart', 'onwebkittransitionend', 'onwheel'
    ];

    // Add event handler patterns
    foreach ($eventHandlers as $handler) {
      $dangerousPatterns[] = '/\s+' . preg_quote($handler) . '\s*=/i';
      $dangerousPatterns[] = '/%20+' . preg_quote($handler) . '%20*=/i';
    }

    // Remove all dangerous patterns
    foreach ($dangerousPatterns as $pattern) {
      $value = preg_replace($pattern, '', $value);
    }

    // Remove potential SQL injection patterns
    $sqlPatterns = [
      '/\b(SELECT|INSERT|DELETE|UPDATE|DROP|UNION|ALTER|CREATE|REPLACE)\b\s+/i', // Followed by space
      '/\b(SELECT|INSERT|DELETE|UPDATE|DROP|UNION|ALTER|CREATE|REPLACE)\b\s*\(/i', // Followed by parentheses
      '/(--|#)/',
      '/;\s*(SELECT|INSERT|DELETE|UPDATE|DROP)/i', // Semicolon followed by SQL keywords
      '/(\bOR\b|\bAND\b)\s+[^=]+=/i'
    ];

	//handle by prepare statement instead
	/*
    foreach ($sqlPatterns as $pattern) {
      $value = preg_replace($pattern, '', $value);
    }
	*/
    return $value;
  }

  // Sanitize all input superglobals
  $_GET = sanitizeInputArray($_GET);
  $_POST = sanitizeInputArray($_POST);
  $_COOKIE = sanitizeInputArray($_COOKIE);
  $_REQUEST = sanitizeInputArray($_REQUEST);
?>