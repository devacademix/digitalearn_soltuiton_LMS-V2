<li class="nav-item dropdown {{ isRoute('admin.certificate-builder.*') ? 'active' : '' }}">
    <a class="nav-link has-dropdown" data-toggle="dropdown" href="#">
        <i class="fas fa-certificate"></i>
        <span>{{ __('Certificate Management') }}</span>
    </a>
    <ul class="dropdown-menu">
        <li class="{{ isRoute('admin.certificate-builder.templates.*', 'active') }}">
            <a class="nav-link" href="{{ route('admin.certificate-builder.templates.index') }}">{{ __('Certificate Templates') }}</a>
        </li>
        <li class="{{ isRoute('admin.certificate-builder.manual-generator', 'active') }}">
            <a class="nav-link" href="{{ route('admin.certificate-builder.manual-generator') }}">{{ __('Manual Generator') }}</a>
        </li>
        <li class="{{ isRoute('admin.certificate-builder.issued.*', 'active') }}">
            <a class="nav-link" href="{{ route('admin.certificate-builder.issued.index') }}">{{ __('Issued Certificates') }}</a>
        </li>
        <li class="{{ isRoute('admin.certificate-builder.index', 'active') }}">
            <a class="nav-link" href="{{ route('admin.certificate-builder.index') }}">{{ __('Legacy Builder') }}</a>
        </li>
    </ul>
</li>
