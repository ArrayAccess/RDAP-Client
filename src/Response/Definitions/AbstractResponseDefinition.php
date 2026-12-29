<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Definitions;

use ArrayAccess\RdapClient\Exceptions\InvalidDataTypeException;
use ArrayAccess\RdapClient\Exceptions\MismatchProtocolBehaviorException;
use ArrayAccess\RdapClient\Interfaces\RdapRequestInterface;
use ArrayAccess\RdapClient\Interfaces\RdapResponseDefinitionInterface;
use ArrayAccess\RdapClient\Interfaces\RdapResponseInterface;
use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataConformanceDataInterface;
use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataNamedInterface;
use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataStringableInterface;
use ArrayAccess\RdapClient\Response\Data\Algorithm;
use ArrayAccess\RdapClient\Response\Data\AsEventActor;
use ArrayAccess\RdapClient\Response\Data\ContactURI;
use ArrayAccess\RdapClient\Response\Data\Country;
use ArrayAccess\RdapClient\Response\Data\Definitions\DomainDefinitionObjectClassName;
use ArrayAccess\RdapClient\Response\Data\Definitions\DsDataDefinition;
use ArrayAccess\RdapClient\Response\Data\Definitions\EntityDefinitionObjectClassName;
use ArrayAccess\RdapClient\Response\Data\Definitions\EventsCollection;
use ArrayAccess\RdapClient\Response\Data\Definitions\NameserverDefinitionObjectClassName;
use ArrayAccess\RdapClient\Response\Data\Definitions\NameServersDefinition;
use ArrayAccess\RdapClient\Response\Data\Definitions\NetworksDefinition;
use ArrayAccess\RdapClient\Response\Data\Definitions\NoticesDefinition;
use ArrayAccess\RdapClient\Response\Data\Definitions\PublicIdsDefinitions;
use ArrayAccess\RdapClient\Response\Data\Definitions\RdapCustomConformanceDataCollection;
use ArrayAccess\RdapClient\Response\Data\Definitions\RemarksDefinition;
use ArrayAccess\RdapClient\Response\Data\Definitions\VariantsDefinition;
use ArrayAccess\RdapClient\Response\Data\Definitions\VCardDefinition;
use ArrayAccess\RdapClient\Response\Data\Definitions\VCardParameters;
use ArrayAccess\RdapClient\Response\Data\Definitions\VCardsDefinitions;
use ArrayAccess\RdapClient\Response\Data\DelegationSigned;
use ArrayAccess\RdapClient\Response\Data\Description;
use ArrayAccess\RdapClient\Response\Data\Digest;
use ArrayAccess\RdapClient\Response\Data\DigestType;
use ArrayAccess\RdapClient\Response\Data\DomainSearchResults;
use ArrayAccess\RdapClient\Response\Data\DsData;
use ArrayAccess\RdapClient\Response\Data\EndAddress;
use ArrayAccess\RdapClient\Response\Data\EndAutNum;
use ArrayAccess\RdapClient\Response\Data\Entities;
use ArrayAccess\RdapClient\Response\Data\EntitySearchResults;
use ArrayAccess\RdapClient\Response\Data\ErrorCode;
use ArrayAccess\RdapClient\Response\Data\EventAction;
use ArrayAccess\RdapClient\Response\Data\EventActor;
use ArrayAccess\RdapClient\Response\Data\EventDate;
use ArrayAccess\RdapClient\Response\Data\Events;
use ArrayAccess\RdapClient\Response\Data\Handle;
use ArrayAccess\RdapClient\Response\Data\Href;
use ArrayAccess\RdapClient\Response\Data\HrefLang;
use ArrayAccess\RdapClient\Response\Data\Identifier;
use ArrayAccess\RdapClient\Response\Data\IpAddresses;
use ArrayAccess\RdapClient\Response\Data\Ipv4;
use ArrayAccess\RdapClient\Response\Data\Ipv6;
use ArrayAccess\RdapClient\Response\Data\IpVersion;
use ArrayAccess\RdapClient\Response\Data\KeyTag;
use ArrayAccess\RdapClient\Response\Data\Label;
use ArrayAccess\RdapClient\Response\Data\Lang;
use ArrayAccess\RdapClient\Response\Data\LdhName;
use ArrayAccess\RdapClient\Response\Data\Link;
use ArrayAccess\RdapClient\Response\Data\Links;
use ArrayAccess\RdapClient\Response\Data\Media;
use ArrayAccess\RdapClient\Response\Data\Name;
use ArrayAccess\RdapClient\Response\Data\NameServers;
use ArrayAccess\RdapClient\Response\Data\NameserverSearchResults;
use ArrayAccess\RdapClient\Response\Data\Network;
use ArrayAccess\RdapClient\Response\Data\Networks;
use ArrayAccess\RdapClient\Response\Data\NonStandards\CustomArrayData;
use ArrayAccess\RdapClient\Response\Data\NonStandards\CustomNamedData;
use ArrayAccess\RdapClient\Response\Data\NonStandards\CustomUnNamedData;
use ArrayAccess\RdapClient\Response\Data\NonStandards\EmptyObject;
use ArrayAccess\RdapClient\Response\Data\Notices;
use ArrayAccess\RdapClient\Response\Data\ObjectClassName;
use ArrayAccess\RdapClient\Response\Data\ParentHandle;
use ArrayAccess\RdapClient\Response\Data\Port43;
use ArrayAccess\RdapClient\Response\Data\PublicIds;
use ArrayAccess\RdapClient\Response\Data\RdapConformance;
use ArrayAccess\RdapClient\Response\Data\Rel;
use ArrayAccess\RdapClient\Response\Data\Remarks;
use ArrayAccess\RdapClient\Response\Data\Roles;
use ArrayAccess\RdapClient\Response\Data\SecureDNS;
use ArrayAccess\RdapClient\Response\Data\StartAddress;
use ArrayAccess\RdapClient\Response\Data\StartAutNum;
use ArrayAccess\RdapClient\Response\Data\Status;
use ArrayAccess\RdapClient\Response\Data\Title;
use ArrayAccess\RdapClient\Response\Data\Type;
use ArrayAccess\RdapClient\Response\Data\UnicodeName;
use ArrayAccess\RdapClient\Response\Data\Value;
use ArrayAccess\RdapClient\Response\Data\Variants;
use ArrayAccess\RdapClient\Response\Data\VcardArray;
use ArrayAccess\RdapClient\Response\Data\ZoneSigned;
use ArrayAccess\RdapClient\Response\Traits\AssertionTrait;

use function array_filter;
use function array_shift;
use function array_values;
use function get_object_vars;
use function gettype;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function sprintf;

use const JSON_UNESCAPED_SLASHES;

abstract class AbstractResponseDefinition implements RdapResponseDefinitionInterface
{
    use AssertionTrait;

    /**
     * @var RdapConformance|null $rdapConformance The RDAP conformance
     */
    protected ?RdapConformance $rdapConformance = null;

    /**
     * @var ObjectClassName|null $objectClassName The object class name
     */
    protected ?ObjectClassName $objectClassName = null;

    /**
     * The RDAP conformance data
     * @var RdapResponseDataConformanceDataInterface<string, RdapResponseDataInterface>|null $rdapConformanceData
     */
    protected ?RdapResponseDataConformanceDataInterface $rdapConformanceData = null;

    /**
     * @var ErrorCode|null $errorCode The error code
     */
    protected ?ErrorCode $errorCode = null;

    /**
     * @var Title|null $title The title
     */
    protected ?Title $title = null;

    /**
     * @var Description|null $description The description
     */
    protected ?Description $description = null;

    /**
     * @var Notices|null $notices The notices
     */
    protected ?Notices $notices = null;

    /**
     * @var Remarks|null $remarks The remarks
     */
    protected ?Remarks $remarks = null;

    /**
     * @var Lang|null $lang The lang
     */
    protected ?Lang $lang = null;

    /**
     * @var Status|null $status The status
     */
    protected ?Status $status = null;

    /**
     * @var Links|null $links The links
     */
    protected ?Links $links = null;

    /**
     * @var Events|null $events The events
     */
    protected ?Events $events = null;

    /**
     * @var Handle|null $handle The handle
     */
    protected ?Handle $handle = null;

    /**
     * @var Entities|null $entities The entities
     */
    protected ?Entities $entities = null;

    /**
     * @var Name|null $name The name
     */
    protected ?Name $name = null;

    /**
     * @var RdapRequestInterface|false|null $relatedRequest The related request
     */
    protected RdapRequestInterface|false|null $relatedRequest = null;

    /**
     * Constructor
     * @param RdapResponseInterface $rdapResponseObject
     */
    public function __construct(
        protected RdapResponseInterface $rdapResponseObject,
    ) {
        $json = json_decode($rdapResponseObject->getResponseJson(), true);
        if (!is_array($json)) {
            throw new InvalidDataTypeException(
                'Response is not valid json content',
            );
        }
        // the extensions must be known before the members they add, whatever the order of the response
        if (isset($json['rdapConformance'])) {
            $json = ['rdapConformance' => $json['rdapConformance'], ...$json];
        }

        foreach ($json as $key => $item) {
            if (!is_string($key)) {
                throw new InvalidDataTypeException(
                    sprintf(
                        'Root key only accepted key string: %s given',
                        gettype($key),
                    ),
                );
            }

            // some servers send null for a member they have no value for
            if ($item === null) {
                continue;
            }

            $this->fill($key, $this->createObject($key, $item, 0));
        }
    }

    /**
     * Fill the property named after a key of the response with the data built from it
     *
     * A subclass with properties of its own fills them, then hands the other keys to its parent.
     *
     * @param string $key
     * @param RdapResponseDataInterface $data
     * @return void
     * @throws InvalidDataTypeException if the data is not of the type of the property
     */
    protected function fill(string $key, RdapResponseDataInterface $data): void
    {
        match ($key) {
            'rdapConformance' => $this->rdapConformance = self::expect($data, RdapConformance::class),
            'objectClassName' => $this->objectClassName = self::expect($data, ObjectClassName::class),
            'errorCode' => $this->errorCode = self::expect($data, ErrorCode::class),
            'title' => $this->title = self::expect($data, Title::class),
            'description' => $this->description = self::expect($data, Description::class),
            'notices' => $this->notices = self::expect($data, Notices::class),
            'remarks' => $this->remarks = self::expect($data, Remarks::class),
            'lang' => $this->lang = self::expect($data, Lang::class),
            'status' => $this->status = self::expect($data, Status::class),
            'links' => $this->links = self::expect($data, Links::class),
            'events' => $this->events = self::expect($data, Events::class),
            'handle' => $this->handle = self::expect($data, Handle::class),
            'entities' => $this->entities = self::expect($data, Entities::class),
            'name' => $this->name = self::expect($data, Name::class),
            default => null,
        };
    }

    /**
     * Check that the data built from a key of the response is of the type of its property
     *
     * @template T of RdapResponseDataInterface
     * @param RdapResponseDataInterface $data
     * @param class-string<T> $class
     * @return T
     * @throws InvalidDataTypeException if the data is not an instance of the class
     */
    protected static function expect(RdapResponseDataInterface $data, string $class): RdapResponseDataInterface
    {
        if (!$data instanceof $class) {
            throw new InvalidDataTypeException(
                sprintf('Data of "%s" must be %s, %s given', $data->getName() ?? '', $class, $data::class),
            );
        }

        return $data;
    }

    /**
     * @inheritDoc
     */
    public function getRdapResponseObject(): RdapResponseInterface
    {
        return $this->rdapResponseObject;
    }

    /**
     * Create object
     *
     * @param string $keyName
     * @param mixed $valueData
     * @param int $depth
     * @return RdapResponseDataInterface
     */
    protected function createObject(
        string $keyName,
        mixed $valueData,
        int $depth,
    ): RdapResponseDataInterface {
        switch ($keyName) {
            case 'rdapConformance':
            case 'status':
            case 'description':
            case 'roles':
                $this->assertArray($valueData, $keyName);
                $this->assertArrayStringValue($valueData, $keyName);
                $valueData = array_values($valueData);
                $data = match ($keyName) {
                    'rdapConformance' => new RdapConformance(...$valueData),
                    'status' => new Status(...$valueData),
                    'roles' => new Roles(...$valueData),
                    'description' => new Description(...$valueData),
                };
                break;
            case 'objectClassName':
            case 'title':
            case 'lang':
            case 'label':
            case 'handle':
            case 'href':
            case 'rel':
            case 'identifier':
            case 'port43':
            case 'eventAction':
            case 'eventActor':
            case 'eventDate':
            case 'ldhName':
            case 'unicodeName':
            case 'media':
            case 'startAddress':
            case 'endAddress':
            case 'parentHandle':
            case 'ipVersion':
            case 'name':
            case 'country':
            case 'digest':
            case 'contact_URI':
                $this->assertString($valueData, $keyName);
                $data = match ($keyName) {
                    'objectClassName' => new ObjectClassName($valueData),
                    'title' => new Title($valueData),
                    'lang' => new Lang($valueData),
                    'label' => new Label($valueData),
                    'handle' => new Handle($valueData),
                    'href' => new Href($valueData),
                    'rel' => new Rel($valueData),
                    'identifier' => new Identifier($valueData),
                    'port43' => new Port43($valueData),
                    'eventAction' => new EventAction($valueData),
                    'eventActor' => new EventActor($valueData),
                    'eventDate' => new EventDate($valueData),
                    'ldhName' => new LdhName($valueData),
                    'unicodeName' => new UnicodeName($valueData),
                    'media' => new Media($valueData),
                    'startAddress' => new StartAddress($valueData),
                    'endAddress' => new EndAddress($valueData),
                    'parentHandle' => new ParentHandle($valueData),
                    'name' => new Name($valueData),
                    'country' => new Country($valueData),
                    'ipVersion' => new IpVersion($valueData),
                    'digest' => new Digest($valueData),
                    'contact_URI' => new ContactURI($valueData),
                };
                break;
            case 'startAutnum':
            case 'endAutnum':
                if (is_string($valueData) && preg_match('/\A\d+\z/', $valueData) === 1) {
                    $valueData = (int) $valueData;
                }
                $this->assertInteger($valueData, $keyName);
                $data = match ($keyName) {
                    'startAutnum' => new StartAutNum($valueData),
                    'endAutnum' => new EndAutNum($valueData),
                };
                break;
            case 'errorCode':
            case 'keyTag':
            case 'digestType':
            case 'algorithm':
                $this->assertInteger($valueData, $keyName);
                $data = match ($keyName) {
                    'errorCode' => new ErrorCode($valueData),
                    'keyTag' => new KeyTag($valueData),
                    'digestType' => new DigestType($valueData),
                    'algorithm' => new Algorithm($valueData),
                };
                break;
            case 'hreflang':
                if (is_string($valueData)) {
                    $valueData = [$valueData];
                }
                $this->assertArray($valueData, $keyName);
                $this->assertArrayStringValue($valueData, $keyName);
                $data = new HrefLang(...array_values($valueData));
                break;
            case 'type':
            case 'value':
                $this->assertStringOrArray($valueData, $keyName);
                // root type should be as string
                if ($depth === 0 && $keyName === 'type') {
                    $this->assertString($valueData, $keyName);
                }
                $data = $keyName === 'type' ? new Type($valueData) : new Value($valueData);
                break;
            case 'ipAddresses':
                $this->assertArray($valueData);
                $this->assertArrayStringKey($valueData, $keyName);
                $values = [];
                foreach ($valueData as $key => $item) {
                    $this->assertArray($item, $key);
                    $this->assertArrayStringValue($item, $key);
                    if ($key === 'v4') {
                        $values[] = new Ipv4(...$item);
                        continue;
                    }
                    if ($key === 'v6') {
                        $values[] = new Ipv6(...$item);
                    }
                }
                $data = new IpAddresses(...$values);
                break;
            case 'delegationSigned':
            case 'zoneSigned':
                $this->assertBoolean($valueData, $keyName);
                $data = $keyName === 'zoneSigned' ? new ZoneSigned($valueData) : new DelegationSigned($valueData);
                break;
            case 'secureDNS':
                $this->assertArray($valueData, $keyName);
                $this->assertArrayStringKey($valueData, $keyName);
                $values = [];
                foreach ($valueData as $key => $item) {
                    if ($item === null) {
                        continue;
                    }
                    $values[] = $this->createObject(
                        $key,
                        $item,
                        $depth + 1,
                    );
                }
                $data = new SecureDNS(...array_values(
                    array_filter($values, static function ($item) {
                        return $item instanceof RdapResponseDataNamedInterface;
                    }),
                ));
                break;
            case 'vcardArray':
                $this->assertArray($valueData, $keyName);
                $name = array_shift($valueData);
                $this->assertString($name);
                // $this->assertEqual($name, 'vcard');
                $values = [];
                foreach ($valueData as $item) {
                    $values[] = $this->createObject(
                        VCardsDefinitions::class,
                        $item,
                        $depth + 1,
                    );
                }
                $values = array_filter($values, static function ($item) {
                    return $item instanceof VCardsDefinitions;
                });
                $data = new VcardArray(...$values);
                break;
            case 'dsData':
            case 'publicIds':
            case 'notices':
            case 'nameservers':
            case 'remarks':
            case 'entities':
            case 'events':
            case 'asEventActor':
            case 'links':
            case 'networks':
            case 'variants':
                $this->assertArray($valueData, $keyName);
                $keyMatch = match ($keyName) {
                    'dsData' => DsDataDefinition::class,
                    'notices' => NoticesDefinition::class,
                    'nameservers' => NameServersDefinition::class,
                    'entities' => EntityDefinitionObjectClassName::class,
                    'remarks' => RemarksDefinition::class,
                    'publicIds' => PublicIdsDefinitions::class,
                    'networks' => NetworksDefinition::class,
                    'variants' => VariantsDefinition::class,
                    'links' => Link::class,
                    'events',
                    'asEventActor' => EventsCollection::class,
                };
                $values = [];
                foreach ($valueData as $item) {
                    $values[] = $this->createObject(
                        $keyMatch,
                        $item,
                        $depth + 1,
                    );
                }
                $data = match ($keyName) {
                    'dsData' => new DsData(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof DsDataDefinition;
                        }),
                    )),
                    'notices' => new Notices(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof NoticesDefinition;
                        }),
                    )),
                    'nameservers' => new NameServers(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof NameServersDefinition;
                        }),
                    )),
                    'entities' => new Entities(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof EntityDefinitionObjectClassName;
                        }),
                    )),
                    'remarks' => new Remarks(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof RemarksDefinition;
                        }),
                    )),
                    'publicIds' => new PublicIds(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof PublicIdsDefinitions;
                        }),
                    )),
                    'events' => new Events(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof EventsCollection;
                        }),
                    )),
                    'links' => new Links(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof Link;
                        }),
                    )),
                    'asEventActor' => new AsEventActor(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof EventsCollection;
                        }),
                    )),
                    'variants' => new Variants(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof VariantsDefinition;
                        }),
                    )),
                    'networks' => new Networks(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof NetworksDefinition;
                        }),
                    )),
                };
                break;
            case 'domainSearchResults':
            case 'entitySearchResults':
            case 'nameserverSearchResults':
                $this->assertArray($valueData, $keyName);
                $values = [];
                $target = match ($keyName) {
                    'domainSearchResults' => DomainDefinitionObjectClassName::class,
                    'entitySearchResults' => EntityDefinitionObjectClassName::class,
                    'nameserverSearchResults' => NameserverDefinitionObjectClassName::class,
                };
                foreach ($valueData as $item) {
                    $values[] = $this->createObject(
                        $target,
                        $item,
                        $depth,
                    );
                }
                $data = match ($keyName) {
                    'domainSearchResults' => new DomainSearchResults(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof DomainDefinitionObjectClassName;
                        }),
                    )),
                    'entitySearchResults' => new EntitySearchResults(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof EntityDefinitionObjectClassName;
                        }),
                    )),
                    'nameserverSearchResults' => new NameserverSearchResults(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof NameserverDefinitionObjectClassName;
                        }),
                    )),
                };
                break;
            case EmptyObject::class:
                $data = new EmptyObject();
                break;
                // vCard
            case VCardDefinition::class:
                $this->assertArray($valueData, $keyName);
                $valueData = array_values($valueData);
                // {0, 1:{}, 2, 3 ...} -> 4
                $this->assertCountGreaterOrEqual($valueData, 4);
                $name = array_shift($valueData);
                // 0 -> name
                $this->assertString($name);
                // 1 -> object type or label
                $object = array_shift($valueData);
                // assert array
                $this->assertArray($object);
                // 3 -> type value
                $typeValue = array_shift($valueData);
                $this->assertString($typeValue);
                // should not empty
                $this->assertCountGreaterThan($valueData, 0);
                $values = [];
                foreach ($valueData as $item) {
                    $this->assertStringOrArray($item);
                    $values[] = $item;
                }
                $parameters = $this->createObject(
                    VCardParameters::class,
                    $object,
                    $depth + 1,
                );
                $data = new VCardDefinition(
                    $name,
                    self::expect($parameters, VCardParameters::class),
                    $typeValue,
                    ...$values,
                );
                break;
            case VCardsDefinitions::class:
                $this->assertArray($valueData, $keyName);
                $values = [];
                foreach ($valueData as $item) {
                    if (!(bool) $item) {
                        continue;
                    }
                    $item = $this->createObject(
                        VCardDefinition::class,
                        $item,
                        $depth + 1,
                    );
                    $values[] = $item;
                }
                $data = new VCardsDefinitions(...array_values(array_filter($values, static function ($item) {
                    return $item instanceof VCardDefinition;
                })));
                break;
            case PublicIdsDefinitions::class:
                $this->assertArray($valueData, $keyName);
                $this->assertArrayStringValue($valueData, $keyName);
                $this->assertArrayStringKey($valueData, $keyName);
                $values = [];
                foreach ($valueData as $k => $item) {
                    $values[] = $this->createObject(
                        $k,
                        $item,
                        $depth,
                    );
                }
                $data = new PublicIdsDefinitions(...array_values(array_filter($values, static function ($item) {
                    return $item instanceof RdapResponseDataNamedInterface;
                })));
                break;
            case Link::class:
            case EventsCollection::class:
            case RemarksDefinition::class:
            case NetworksDefinition::class:
            case VariantsDefinition::class:
            case 'network':
            case VCardParameters::class:
            case NoticesDefinition::class:
            case NameServersDefinition::class:
            case DomainDefinitionObjectClassName::class:
            case EntityDefinitionObjectClassName::class:
            case NameserverDefinitionObjectClassName::class:
            case DsDataDefinition::class:
                $this->assertArray($valueData, $keyName);
                $this->assertArrayStringKey($valueData, $keyName);
                $values = [];
                foreach ($valueData as $key => $item) {
                    if ($item === null) {
                        continue;
                    }
                    $values[] = $this->createObject(
                        $key,
                        $item,
                        $depth + 1,
                    );
                }
                $data = match ($keyName) {
                    Link::class => new Link(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof HrefLang
                                || $item instanceof Value
                                || $item instanceof Rel
                                || $item instanceof Href
                                || $item instanceof Title
                                || $item instanceof Media
                                || $item instanceof Type;
                        }),
                    )),
                    EntityDefinitionObjectClassName::class => new EntityDefinitionObjectClassName(
                        ...array_values(
                            array_filter($values, static function ($item) {
                                return $item instanceof RdapResponseDataNamedInterface;
                            }),
                        ),
                    ),
                    RemarksDefinition::class => new RemarksDefinition(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof RdapResponseDataNamedInterface;
                        }),
                    )),
                    'network' => new Network(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof RdapResponseDataNamedInterface;
                        }),
                    )),
                    VariantsDefinition::class => new VariantsDefinition(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof RdapResponseDataNamedInterface;
                        }),
                    )),
                    NetworksDefinition::class => new NetworksDefinition(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof RdapResponseDataNamedInterface;
                        }),
                    )),
                    VCardParameters::class => new VCardParameters(
                        ...array_values(
                            array_filter($values, static function ($item) {
                                return $item instanceof RdapResponseDataNamedInterface
                                    || $item instanceof RdapResponseDataStringableInterface;
                            }),
                        ),
                    ),
                    EventsCollection::class => new EventsCollection(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof EventActor
                                || $item instanceof EventAction
                                || $item instanceof EventDate
                                || $item instanceof Links;
                        }),
                    )),
                    NoticesDefinition::class => new NoticesDefinition(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof RdapResponseDataNamedInterface;
                        }),
                    )),
                    NameServersDefinition::class => new NameServersDefinition(...array_values(
                        array_filter($values, static function ($item) {
                            return $item instanceof RdapResponseDataNamedInterface;
                        }),
                    )),
                    DomainDefinitionObjectClassName::class => new DomainDefinitionObjectClassName(
                        ...array_values(
                            array_filter($values, static function ($item) {
                                return $item instanceof RdapResponseDataNamedInterface;
                            }),
                        ),
                    ),
                    NameserverDefinitionObjectClassName::class => new NameserverDefinitionObjectClassName(
                        ...array_values(
                            array_filter($values, static function ($item) {
                                return $item instanceof RdapResponseDataNamedInterface;
                            }),
                        ),
                    ),
                    DsDataDefinition::class => new DsDataDefinition(
                        ...array_values(
                            array_filter($values, static function ($item) {
                                return $item instanceof RdapResponseDataNamedInterface;
                            }),
                        ),
                    ),
                };
                break;
            default:
                if ($depth === 0 && $this->rdapConformance?->announces($keyName) === true) {
                    $this->rdapConformanceData ??= new RdapCustomConformanceDataCollection();
                    $data = $this->rdapConformanceData->addFromData(
                        $keyName,
                        $valueData,
                    );
                } else {
                    $values = [];
                    if (is_array($valueData)) {
                        foreach ($valueData as $key => $item) {
                            if (is_string($key)) {
                                $values[] = new CustomNamedData($key, $item);
                                continue;
                            }
                            $values[] = new CustomUnNamedData($item);
                        }
                        $data = new CustomArrayData($keyName, ...$values);
                    } else {
                        $data = new CustomNamedData($keyName, $valueData);
                    }
                }
                break;
        }

        return $data;
    }

    /**
     * @inheritDoc
     */
    public function getRdapConformance(): ?RdapConformance
    {
        return $this->rdapConformance;
    }

    /**
     * @inheritDoc
     */
    public function getRdapConformanceData(): ?RdapResponseDataConformanceDataInterface
    {
        return $this->rdapConformanceData;
    }

    /**
     * @return ObjectClassName|null
     */
    public function getObjectClassName(): ?ObjectClassName
    {
        return $this->objectClassName;
    }

    /**
     * @inheritDoc
     */
    public function getErrorCode(): ?ErrorCode
    {
        return $this->errorCode;
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): ?Title
    {
        return $this->title;
    }

    /**
     * @inheritDoc
     */
    public function getStatus(): ?Status
    {
        return $this->status;
    }

    /**
     * @inheritDoc
     */
    public function getDescription(): ?Description
    {
        return $this->description;
    }

    /**
     * @inheritDoc
     */
    public function getLang(): ?Lang
    {
        return $this->lang;
    }

    /**
     * @inheritDoc
     */
    public function getNotices(): ?Notices
    {
        return $this->notices;
    }

    /**
     * @inheritDoc
     */
    public function getRemarks(): ?Remarks
    {
        return $this->remarks;
    }

    /**
     * @inheritDoc
     */
    public function getLinks(): ?Links
    {
        return $this->links;
    }

    /**
     * @inheritDoc
     */
    public function getHandle(): ?Handle
    {
        return $this->handle;
    }

    /**
     * @inheritDoc
     */
    public function getEvents(): ?Events
    {
        return $this->events;
    }

    /**
     * @inheritDoc
     */
    public function getEntities(): ?Entities
    {
        return $this->entities;
    }

    /**
     * @inheritDoc
     */
    public function getRegistrantOrganization(): ?string
    {
        foreach (($this->getEntities()?->getEntities() ?? []) as $entity) {
            $organization = $entity->hasRole('registrant') ? $entity->getOrganizationName() : null;
            if ($organization !== null) {
                return $organization;
            }
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    public function getSelfURL(): ?string
    {
        foreach (($this->getLinks()?->getLinks() ?? []) as $link) {
            $url = $link->getHref()?->getPlainData();
            if ($link->getRel()?->getPlainData() === 'self' && $url !== null && $url !== '') {
                return $url;
            }
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    public function getName(): ?Name
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function isError(): bool
    {
        return $this->getErrorCode() !== null;
    }

    /**
     * @inheritDoc
     */
    public function getRelatedRequest(): ?RdapRequestInterface
    {
        if ($this->relatedRequest !== null) {
            return $this->relatedRequest === false ? null : $this->relatedRequest;
        }
        $this->relatedRequest = false;
        foreach (($this->getLinks()?->getLinks() ?? []) as $link) {
            if ($link->getRel()?->getPlainData() !== 'related') {
                continue;
            }
            $type = $link->getType()?->getPlainData();
            if (!is_string($type) || !str_contains($type, 'application/rdap+json')) {
                continue;
            }
            $url = $link->getHref()?->getPlainData();
            if (!is_string($url) || $url === '') {
                continue;
            }
            $request = $this->createObjectRdapRequestURL($url);
            if ($request !== null) {
                return $this->relatedRequest = $request;
            }
        }
        return null;
    }

    /**
     * Create object from RDAP request URL
     *
     * @param string|null $url
     * @return RdapRequestInterface|null
     */
    private function createObjectRdapRequestURL(?string $url): ?RdapRequestInterface
    {
        if ($url !== null && preg_match('~^https?://~i', $url) === 1) {
            try {
                return $this
                    ->getRdapResponseObject()
                    ->getRequest()
                    ->withRdapSearchURL($url);
            } catch (MismatchProtocolBehaviorException) {
            }
        }

        return null;
    }

    /**
     * Prevent set object prop
     *
     * @param string $name
     * @param mixed $value
     * @return void
     */
    public function __set(string $name, mixed $value): void
    {
        // pass
    }

    /**
     * @param string $name
     * @return mixed
     */
    public function __get(string $name): mixed
    {
        return get_object_vars($this)[$name] ?? null;
    }

    /**
     * @return array<string, RdapResponseDataInterface>
     */
    public function jsonSerialize(): array
    {
        $data = [];
        foreach (get_object_vars($this) as $key => $value) {
            if ($key === 'rdapConformanceData') {
                continue;
            }
            if ($value instanceof RdapResponseDataNamedInterface) {
                $data[$value->getName()] = $value;
            }
        }
        foreach (($this->getRdapConformanceData() ?? []) as $key => $item) {
            $data[$key] ??= $item;
        }
        return $data;
    }

    /**
     * @return string returns the JSON representation of the object
     */
    public function __toString(): string
    {
        $json = json_encode($this, JSON_UNESCAPED_SLASHES);

        return $json === false ? '' : $json;
    }
}
