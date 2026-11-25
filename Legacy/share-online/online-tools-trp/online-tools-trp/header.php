<?php
  $userType = $_SESSION['user_type'];

  $allowedUserTypesForScoreProject = ["1", "2", "3", "4", "5", "6"];
  $allowedUserTypesForAdmin = ["1"];

  $isScoreProjectLinkVisible = in_array($userType ?? '', $allowedUserTypesForScoreProject);
  $isAdminLinkVisible = in_array($userType ?? '', $allowedUserTypesForAdmin);

  $userName = $_SESSION['display_name']?? "User";
?>
<style>
  :root {
    --color-white: #ffffff;
    --color-greyMystic: #e3e6e8;
    --color-greyAthens: #f7f8f9;
    --color-brand: #4B286D;
    --color-default: #2a2c2e;
    --color-light: #54595f;
    --color-greyCharcoal: #2a2c2e;
    --color-purpleDeluge: #7037a3;
    --color-purpleTelus: #4B286D;
  }

  body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen', 'Ubuntu', 'Cantarell', sans-serif;
  }

  /* Header Styles */
  .header-wrapper {
    width: 100%;
    padding: 1.5rem 1rem;
    border-bottom: 1px solid #e3e6e8;
    z-index: 1;
    background-color: var(--color-white);
    zoom: 0.85;
  }

  .header-main {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin: 0 4rem;
  }

  .logo-main {
    display: flex;
    gap: 1rem;
    align-items: center;
    cursor: pointer;
  }

  .logo-main img {
    width: 115px;
    height: auto;
  }

  .logo-text {
    font-size: 16px;
    font-weight: 700;
    color: var(--color-light);
    display: block;
  }

  /* Navigation Styles */
  .nav-wrapper {
    margin: 0 2rem;
  }

  .navbar {
    background-color: var(--color-white);
    display: flex;
    gap: 1.5rem;
  }

  .nav-item {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.25rem;
    cursor: pointer;
    position: relative;
    background: none;
    border: none;
    font-family: inherit;
    text-decoration: none;
    border-radius: 2rem;
  }

  .nav-item__label {
    color: var(--color-greyCharcoal)!important;
    font-size: 16px;
    font-weight: 500;
  }

  .nav-item:hover {
    background-color: var(--color-greyAthens);
    outline: 2px solid var(--color-purpleDeluge);
    text-decoration: none !important;
  }

  .nav-item:hover .nav-item__label {
    color: var(--color-purpleTelus);
  }

  .nav-item.nav-item_active {
    background-color: var(--color-greyAthens);
    outline: 2px solid var(--color-purpleTelus);
  }

  .nav-item.nav-item_active .nav-item__label {
    color: var(--color-purpleTelus);
    font-weight: 700;
  }

  .nav-item__sub-nav-wrapper {
    position: absolute;
    top: 2.75rem;
    left: 0;
    max-width: 289px;
    min-width: 192px;
    background-color: var(--color-white);
    border: 1px solid var(--color-greyMystic);
    border-radius: 6px;
    box-shadow: rgba(0, 0, 0, 0.1) 0px 4px 8px 0px;
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.2s ease;
    z-index: 10;
  }

  .nav-item__sub-nav-wrapper.open {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
  }

  .nav-item__sub-nav-wrapper ul {
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    list-style: none;
    padding: 0.5rem 0;
    margin: 0;
  }

  .nav-item__sub-nav-wrapper ul li {
    padding: 0.5rem 1rem;
    cursor: pointer;
    color: var(--color-greyCharcoal);
    font-size: 14px;
    transition: all 0.2s ease;
  }

  .nav-item__sub-nav-wrapper ul li:hover {
    background-color: var(--color-greyAthens);
    color: var(--color-purpleTelus);
  }

  .nav-item__sub-nav-wrapper ul li.active {
    color: var(--color-purpleTelus);
    border-left: 3px solid var(--color-purpleTelus);
  }

  /* Profile Styles */
  .profile-wrapper {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    margin-left: auto;
  }

  .profile-info {
    display: flex;
    align-items: center;
    gap: 0.5rem;
  }

  .profile-icon {
    width: 20px;
    height: 20px;
    fill: var(--color-default);
  }

  .profile-name {
    font-weight: bold;
    font-size: 16px;
    color: var(--color-default);
  }

    /* Logout Button Styles */
  .logout-button {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    background-color: var(--color-greyAthens);
    border: 1px solid var(--color-greyMystic);
    cursor: pointer;
    border-radius: 50%;
    transition: all 0.2s ease;
    position: relative;
    transform: scale(1);
  }

  .logout-button:hover {
    background-color: var(--color-greyMystic);
    border-color: var(--color-purpleDeluge);
  }

  .logout-icon {
    width: 20px;
    height: 20px;
    fill: var(--color-default);
    transition: fill 0.2s ease;
  }

  .logout-button:hover .logout-icon {
    fill: var(--color-brand);
  }

  /* Tooltip Styles */
  .tooltip {
    position: absolute;
    top: 38px;
    left: 50%;
    transform: translateX(-50%);
    background-color: var(--color-greyCharcoal);
    color: var(--color-white);
    padding: 0.25rem 0.5rem;
    font-size: 12px;
    white-space: nowrap;
    opacity: 0;
    visibility: hidden;
    z-index: 20;
  }

  .logout-button:hover .tooltip {
    opacity: 1;
    visibility: visible;
  }
</style>
<header class="header-wrapper">
  <div class="header-main">
    <div class="logo-main" onclick="navigateToHome()">
      <img src="https://images.ctfassets.net/fikanzmkdlqn/24Npa1YcWK80UQw5IZQunH/1ea5fdb2d1ee84b212ce778e713ab9f4/TELUS_Logo.svg" alt="TELUS Logo">
      <span class="logo-text">TRP Online Tool</span>
    </div>
    <!-- Navigation (shown when user is logged in) -->
    <div class="nav-wrapper" id="navigation">
      <nav class="navbar">
        <a id="project_list" class="nav-item nav-item_active" href="/TRP/#projectList-1-0-0-0-0-3">
          <span  class="nav-item__label">Project List</span>
        </a>
        <?php if($isScoreProjectLinkVisible) { ?>
          <a id="score_results" class="nav-item" href="/TRP/#score_results-0">
            <span class="nav-item__label">SCORE Project</span>
          </a>
        <?php } ?>
        <?php if($isAdminLinkVisible) { ?>
          <a id="admin_tool" class="nav-item" href="/TRP/#adminTool-0">
            <span class="nav-item__label">Admin Tool</span>
          </a>
        <?php } ?>
      </nav>
    </div>
    <!-- Profile with Logout Button -->
    <div class="profile-wrapper">
      <div class="profile-info">
        <svg class="profile-icon" viewBox="0 0 24 24">
          <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
        </svg>
        <span class="profile-name"><?php echo $userName.' [ '.$_SESSION['accountType'].' ]'; ?></span>
      </div>
      <button class="logout-button" onclick="checkSESSION(3)">
        <svg class="logout-icon" fill="currentColor" viewBox="0 0 1024 1024" xmlns="http://www.w3.org/2000/svg">
          <path d="M868 732h-70.3c-4.8 0-9.3 2.1-12.3 5.8-7 8.5-14.5 16.7-22.4 24.5a353.84 353.84 0 0 1-112.7 75.9A352.8 352.8 0 0 1 512.4 866c-47.9 0-94.3-9.4-137.9-27.8a353.84 353.84 0 0 1-112.7-75.9 353.28 353.28 0 0 1-76-112.5C167.3 606.2 158 559.9 158 512s9.4-94.2 27.8-137.8c17.8-42.1 43.4-80 76-112.5s70.5-58.1 112.7-75.9c43.6-18.4 90-27.8 137.9-27.8 47.9 0 94.3 9.3 137.9 27.8 42.2 17.8 80.1 43.4 112.7 75.9 7.9 7.9 15.3 16.1 22.4 24.5 3 3.7 7.6 5.8 12.3 5.8H868c6.3 0 10.2-7 6.7-12.3C798 160.5 663.8 81.6 511.3 82 271.7 82.6 79.6 277.1 82 516.4 84.4 751.9 276.2 942 512.4 942c152.1 0 285.7-78.8 362.3-197.7 3.4-5.3-.4-12.3-6.7-12.3zm88.9-226.3L815 393.7c-5.3-4.2-13-.4-13 6.3v76H488c-4.4 0-8 3.6-8 8v56c0 4.4 3.6 8 8 8h314v76c0 6.7 7.8 10.5 13 6.3l141.9-112a8 8 0 0 0 0-12.6z"/>
        </svg>
        <div class="tooltip">Logout</div>
      </button>
    </div>
  </div>
</header>
<script>
  function handleHashChange() {
    const navLinks = document.querySelectorAll('nav a.nav-item');
    navLinks.forEach(link => link.classList.remove('nav-item_active'));
    const hashId = window.location.hash;
    if(hashId.includes('score_results')) {
      document.getElementById('score_results').classList.add('nav-item_active');
    } else if(hashId.includes('adminTool')) {
      document.getElementById('admin_tool').classList.add('nav-item_active');
    } else {
      document.getElementById('project_list').classList.add('nav-item_active');
    }
  }

  window.addEventListener('hashchange', function() {
    handleHashChange();
  });

  handleHashChange();
</script>